import pandas as pd
import mysql.connector
from surprise import Dataset, Reader, KNNBasic
from surprise.model_selection import train_test_split
import random

print("🚀 Script started...")

# --- Connect to MySQL ---
print("🔗 Connecting to MySQL...")
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="cnc_copy"
)
cursor = db.cursor()

# --- Load interactions with ratings only ---
print("📥 Loading user-product interactions with ratings...")
cursor.execute("SELECT userID, productID, rating FROM user_product_interaction WHERE rating > 0")
interactions = cursor.fetchall()

if not interactions:
    print("❌ No ratings found in user_product_interaction.")
    exit()

# --- Prepare data for Surprise ---
print("📊 Preparing dataset for Surprise...")
reader = Reader(rating_scale=(1, 5))
df = pd.DataFrame(interactions, columns=["userID", "productID", "rating"])
data = Dataset.load_from_df(df, reader)
trainset = data.build_full_trainset()

# --- Train item-based collaborative filtering model ---
print("🧠 Training KNN model...")
algo = KNNBasic(sim_options={"name": "cosine", "user_based": False})
algo.fit(trainset)

# --- Get usernames and statuses ---
print("👤 Fetching users (excluding banned)...")
cursor.execute("SELECT userID, username FROM users WHERE status = 'active'")
active_users = cursor.fetchall()
user_map = {user_id: username for user_id, username in active_users}
active_user_ids = set(user_map.keys())

# --- Get product names ---
print("📦 Fetching product names...")
cursor.execute("SELECT productID, productName FROM product")
product_map = {product_id: name for product_id, name in cursor.fetchall()}

# --- Generate recommendations ---
print("🎯 Generating recommendations...")
user_ids = df["userID"].unique()
all_products = df["productID"].unique()
recommendations = []

for user_id in user_ids:
    if user_id not in active_user_ids:
        continue  # skip banned users

    rated = df[df["userID"] == user_id]["productID"].tolist()
    unseen = [pid for pid in all_products if pid not in rated]

    predictions = []
    for pid in unseen:
        sims = []
        for seen_pid in rated:
            try:
                inner_seen = trainset.to_inner_iid(seen_pid)
                inner_unseen = trainset.to_inner_iid(pid)
                sim_score = algo.sim[inner_unseen][inner_seen]
                sims.append(sim_score)
            except:
                continue
        avg_sim = sum(sims) / len(sims) if sims else 0
        est_rating = algo.predict(user_id, pid).est
        predictions.append((pid, est_rating, avg_sim))

    # Shuffle all predictions and randomly select 8
    random.shuffle(predictions)
    top_preds = predictions[:8]

    # Print formatted table
    username = user_map.get(user_id, "Unknown")
    print(f"\n👤 {username} (ID: {user_id}) – Top {len(top_preds)} Recommendations:")
    print(f"{'Product ID':<12} {'Product Name':<40} {'Predicted Rating':<18} {'Avg Cosine Similarity'}")
    print("-" * 95)

    for pid, score, sim in top_preds:
        pname = product_map.get(pid, "Unknown Product")
        print(f"{pid:<12} {pname[:38]:<40} {score:<18.3f} {sim:.4f}")
        recommendations.append((user_id, pid, score))

# --- Save to database ---
print("\n💾 Saving recommendations to database...")
cursor.execute("DELETE FROM recommendations")
for user_id, product_id, score in recommendations:
    cursor.execute(
        "INSERT INTO recommendations (userID, productID, score) VALUES (%s, %s, %s)",
        (int(user_id), int(product_id), float(score))
    )

db.commit()
cursor.close()
db.close()

print("✅ Recommendations updated successfully.")

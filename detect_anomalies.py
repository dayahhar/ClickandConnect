import pandas as pd
import numpy as np
from sklearn.ensemble import IsolationForest
from sqlalchemy import create_engine, text
from datetime import datetime, timedelta
import os

# --- Database connection ---
engine = create_engine("mysql+mysqlconnector://root:@localhost/cnc_copy")

# --- Load data from `ratings` table ---
query = "SELECT userID, productID, rating, created_at as interactionTime FROM ratings"
df = pd.read_sql(query, engine)
df['interactionTime'] = pd.to_datetime(df['interactionTime'])

# --- Preprocessing ---
df = df.sort_values(['userID', 'interactionTime'])
df['time_diff'] = df.groupby('userID')['interactionTime'].diff().dt.total_seconds().fillna(0)
df['rating_count'] = df.groupby('userID')['rating'].transform('count')
df['five_star_count'] = df.groupby('userID')['rating'].transform(lambda x: (x == 5).sum())
df['burstiness'] = df.groupby('userID')['time_diff'].transform(lambda x: x.std() if len(x) > 1 else 0)

# --- Feature set for model ---
features = df[['userID', 'time_diff', 'rating_count', 'five_star_count', 'burstiness']].drop_duplicates('userID')
X = features[['time_diff', 'rating_count', 'five_star_count', 'burstiness']].fillna(0)

# --- Train Isolation Forest ---
model = IsolationForest(contamination=0.05, random_state=42)
features['is_suspicious'] = model.fit_predict(X)
features['is_suspicious'] = features['is_suspicious'].map({1: 0, -1: 1})

# --- Initialize ---
banned_users = []
warned_users = []

# --- Burst detection based on high ratings (4★ or 5★ in short time) ---
for user_id in df['userID'].unique():
    user_ratings = df[(df['userID'] == user_id) & (df['rating'] >= 4)].sort_values('interactionTime')

    for i in range(len(user_ratings)):
        window = user_ratings.iloc[i:i+10]
        if len(window) < 8:
            continue

        time_span = (window['interactionTime'].iloc[-1] - window['interactionTime'].iloc[0]).total_seconds()

        if len(window) >= 10 and time_span <= 300:
            # Ban the user
            with engine.begin() as conn:
                conn.execute(text("UPDATE users SET status = 'banned' WHERE userID = :uid"), {"uid": int(user_id)})
            banned_users.append(user_id)
            print(f"BANNED: User {user_id}")
            break

        elif len(window) >= 8 and time_span <= 120:
            warned_users.append(user_id)
            print(f"WARNING: User {user_id}")
            break

    # If not banned or warned, check ML suspicion
    if user_id not in banned_users and user_id not in warned_users:
        if features[features['userID'] == user_id]['is_suspicious'].iloc[0] == 1:
            print(f"SUSPICIOUS (but not bursty enough): {user_id}")
        else:
            print(f"OK: User {user_id}")

# --- Logging to file ---
now = datetime.now()
os.makedirs("../logs", exist_ok=True)
with open("../logs/anomaly_log.txt", "a", encoding="utf-8") as log:
    for uid in banned_users:
        log.write(f"{now} - User {uid}: BANNED (burst detection)\n")
    for uid in warned_users:
        log.write(f"{now} - User {uid}: WARNING (burst detection)\n")

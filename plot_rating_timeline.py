import pandas as pd
import matplotlib.pyplot as plt
import seaborn as sns
from sqlalchemy import create_engine
from datetime import datetime
import os

# Connect to MySQL database
engine = create_engine("mysql+pymysql://root:@localhost/cnc_copy")

# Load ratings with usernames and status
query = """
    SELECT r.userID, u.username, u.status, r.rating, r.created_at AS interactionTime
    FROM ratings r
    JOIN users u ON r.userID = u.userID
    WHERE r.rating > 0
"""
df = pd.read_sql(query, engine)
df['interactionTime'] = pd.to_datetime(df['interactionTime'])

# Analyze user patterns
def analyze_user_patterns(df):
    user_features = []
    for user_id in df['userID'].unique():
        user_data = df[df['userID'] == user_id]
        username = user_data['username'].iloc[0]

        rating_variance = user_data['rating'].var()
        rating_std = user_data['rating'].std()
        extreme_rating_ratio = len(user_data[user_data['rating'].isin([1, 5])]) / len(user_data)
        avg_rating = user_data['rating'].mean()
        
        user_data_sorted = user_data.sort_values('interactionTime')
        rating_changes = abs(user_data_sorted['rating'].diff()).sum()

        user_features.append({
            'userID': user_id,
            'username': username,
            'rating_variance': rating_variance,
            'rating_std': rating_std,
            'extreme_ratio': extreme_rating_ratio,
            'avg_rating': avg_rating,
            'rating_velocity': rating_changes,
            'total_ratings': len(user_data)
        })

    return pd.DataFrame(user_features)

pattern_features = analyze_user_patterns(df)

# Classify risk level
def classify_user_risk(features_df):
    risk_classifications = []
    for _, user in features_df.iterrows():
        risk_level = "LOW"
        risk_factors = []

        if user['rating_variance'] == 0 and user['avg_rating'] == 5:
            risk_level = "HIGH"
            risk_factors.append("Flat maximum ratings")

        if user['extreme_ratio'] > 0.8:
            risk_level = "HIGH"
            risk_factors.append("Excessive extreme ratings")

        if user['rating_velocity'] > user['total_ratings'] * 2:
            if risk_level == "LOW":
                risk_level = "MEDIUM"
            risk_factors.append("High rating velocity")

        if user['rating_std'] > 2.0:
            if risk_level == "LOW":
                risk_level = "MEDIUM"
            risk_factors.append("Erratic rating pattern")

        risk_classifications.append({
            'userID': user['userID'],
            'username': user['username'],
            'risk_level': risk_level,
            'risk_factors': risk_factors
        })

    return pd.DataFrame(risk_classifications)

risk_analysis = classify_user_risk(pattern_features)

# Burst detection logic: suspicious if ≥8 ratings of 5★ within 2 minutes
suspicious_users = []
for user_id in df['userID'].unique():
    user_ratings = df[(df['userID'] == user_id) & (df['rating'] == 5)].sort_values('interactionTime')
    times = user_ratings['interactionTime'].tolist()

    for i in range(len(times) - 7):
        time_span = (times[i + 7] - times[i]).total_seconds()
        if time_span <= 120:
            suspicious_users.append(user_id)
            print(f"SUSPICIOUS: User {user_id} - 8x 5★ ratings in {time_span:.1f} seconds")
            break

# Flag users as suspicious
risk_analysis['suspicious_flag'] = risk_analysis['userID'].apply(
    lambda uid: 'YES' if uid in suspicious_users else 'NO'
)

# Mark users as suspicious if they have specific high-risk factors
risk_analysis['suspicious_flag'] = risk_analysis.apply(
    lambda row: 'YES' if (
        row['userID'] in suspicious_users or
        'Excessive extreme ratings' in row['risk_factors']
    ) else 'NO',
    axis=1
)

# Merge user status
user_status = df[['userID', 'status']].drop_duplicates()
risk_analysis = pd.merge(risk_analysis, user_status, on='userID', how='left')

# Plot setup
all_user_ids = df['userID'].unique()
num_users = len(all_user_ids)
cols = 4
rows = -(-num_users // cols)

fig, axes = plt.subplots(rows, cols, figsize=(20, 5 * rows))
axes = axes.flatten()

for idx, user_id in enumerate(all_user_ids):
    user_df = df[df['userID'] == user_id].sort_values('interactionTime')
    if user_df.empty:
        continue

    username = user_df['username'].iloc[0]
    user_row = risk_analysis[risk_analysis['userID'] == user_id].iloc[0]
    status = str(user_row['status']).lower()
    is_banned = status == 'banned'
    is_suspicious = user_row['suspicious_flag'] == 'YES'

    color = 'red' if is_banned else 'orange' if is_suspicious else 'blue'
    title = f"User {user_id} ({username})"
    if is_banned:
        title += "BANNED"
    elif is_suspicious:
        title += "SUSPECTED"

    sns.lineplot(
        data=user_df,
        x='interactionTime',
        y='rating',
        marker='o',
        ax=axes[idx],
        linewidth=2.5,
        color=color
    )
    axes[idx].set_title(title)
    axes[idx].set_xlabel("Time")
    axes[idx].set_ylabel("Rating")
    axes[idx].set_ylim(0.5, 5.5)
    axes[idx].tick_params(axis='x', rotation=45)
    axes[idx].grid(True)

# Remove unused subplots
for j in range(idx + 1, len(axes)):
    fig.delaxes(axes[j])

# Save output
plt.tight_layout()
output_file = "dashboard_all_users_rating_timeline.png"
plt.savefig(output_file, dpi=300, bbox_inches='tight')
plt.close()

try:
    os.startfile(output_file)
except:
    print(f"Could not auto-open file. Please manually open: {output_file}")

# Terminal summary
print("📈 User Activity Pattern Analysis Complete")
print(f"📊 Total users analyzed: {len(all_user_ids)}")
print(f"📈 Timeline visualization saved as: {output_file}")

print("\n🔍 Risk Level Distribution:")
for level, count in risk_analysis['risk_level'].value_counts().items():
    print(f"   {level}: {count} users")

print("\n🚨 Detailed Risk Analysis:")
for _, user in risk_analysis.iterrows():
    if user['risk_level'] != 'LOW' or user['suspicious_flag'] == 'YES':
        flags = []
        if user['suspicious_flag'] == 'YES':
            flags.append("SUSPECTED")
        if user['status'] == 'banned':
            flags.append("BANNED")
        print(f"User {user['userID']} ({user['username']}): {user['risk_level']} - {', '.join(user['risk_factors'])} {' '.join(flags)}")

banned_users = risk_analysis[risk_analysis['status'] == 'banned']
if not banned_users.empty:
    print("\n⛔ BANNED USERS:")
    for _, user in banned_users.iterrows():
        print(f"- User {user['userID']} ({user['username']})")
else:
    print("\n✅ No banned users.")

# Export files
pattern_features.to_csv('user_pattern_features.csv', index=False)
risk_analysis.to_csv('user_risk_analysis.csv', index=False)

print("\n💾 Analysis files saved:")
print("   - user_pattern_features.csv")
print("   - user_risk_analysis.csv")

import pandas as pd
from db_config import connect
from mysql.connector import Error
import re

def normalize_name(name):
    name = name.lower()
    name = re.sub(r'\s+', ' ', name)
    name = re.sub(r'[^\w\s]', '', name)
    name = re.sub(r'\b(black|blue|silver|gold|white|green|pink|gray|grey|128gb|256gb|512gb|6gb|8gb|12gb|16gb|32gb|64gb|1tb|2tb)\b', '', name)
    name = name.strip()
    return name

def get_or_create_category_id(category_name):
    db = connect()
    cursor = db.cursor()
    cursor.execute("SELECT categoryID FROM category WHERE categoryName = %s", (category_name,))
    result = cursor.fetchone()
    if result:
        category_id = result[0]
    else:
        cursor.execute("INSERT INTO category (categoryName) VALUES (%s)", (category_name,))
        db.commit()
        category_id = cursor.lastrowid
        print(f"🆕 Added new category: {category_name}")
    cursor.close()
    db.close()
    return category_id

def get_or_create_brand_id(brand_name):
    db = connect()
    cursor = db.cursor()
    cursor.execute("SELECT brandID FROM brand WHERE brandName = %s", (brand_name,))
    result = cursor.fetchone()
    if result:
        brand_id = result[0]
    else:
        cursor.execute("INSERT INTO brand (brandName) VALUES (%s)", (brand_name,))
        db.commit()
        brand_id = cursor.lastrowid
        print(f"🆕 Added new brand: {brand_name}")
    cursor.close()
    db.close()
    return brand_id

def get_existing_product_id(product_name):
    db = connect()
    cursor = db.cursor()
    cursor.execute("SELECT productID FROM product WHERE TRIM(LOWER(productName)) = %s", (product_name.strip().lower(),))
    result = cursor.fetchone()
    cursor.close()
    db.close()
    return result[0] if result else None

def insert_product(product_name, description, image_url, category_id, brand_id):
    db = connect()
    cursor = db.cursor()
    cursor.execute("""
        INSERT INTO product (productName, description, imageURL, categoryID, brandID)
        VALUES (%s, %s, %s, %s, %s)
    """, (product_name, description, image_url, category_id, brand_id))
    product_id = cursor.lastrowid
    db.commit()
    cursor.close()
    db.close()
    return product_id

def update_product(product_id, product_name, description, image_url, category_id, brand_id):
    db = connect()
    cursor = db.cursor()
    cursor.execute("""
        UPDATE product
        SET productName = %s, description = %s, imageURL = %s, categoryID = %s, brandID = %s
        WHERE productID = %s
    """, (product_name, description, image_url, category_id, brand_id, product_id))
    db.commit()
    cursor.close()
    db.close()
    print(f"🔁 Updated product: {product_name}")

def insert_pricing(product_id, platform, price, url, rating=None):
    db = connect()
    cursor = db.cursor()
    cursor.execute("""
        INSERT INTO pricing (productID, platform, price, productURL, rating)
        VALUES (%s, %s, %s, %s, %s)
    """, (product_id, platform, price, url, rating))
    db.commit()
    cursor.close()
    db.close()

def load_and_insert_excel(file_path):
    df = pd.read_excel(file_path)

    print("📋 Excel columns detected:", df.columns.tolist())

    for _, row in df.iterrows():
        product_name = str(row['name']).strip()
        category = str(row['category']).strip().capitalize() if pd.notna(row['category']) else ""
        image_url = str(row['image-src']).strip() if pd.notna(row['image-src']) else "https://via.placeholder.com/150"
        description = str(row['description']).strip() if pd.notna(row['description']) else "No description"

        if not (product_name and category):
            print(f"⚠️ Skipping product with missing name/category: {row}")
            continue

        brand = product_name.split()[0]
        brand_id = get_or_create_brand_id(brand)
        category_id = get_or_create_category_id(category)

        product_id = get_existing_product_id(product_name)
        if product_id:
            update_product(product_id, product_name, description, image_url, category_id, brand_id)
        else:
            product_id = insert_product(product_name, description, image_url, category_id, brand_id)

        platform = str(row['platform']).strip() if pd.notna(row['platform']) else "Unknown"
        raw_price = str(row['price']).replace("RM", "").replace(",", "").strip()
        try:
            price = float(raw_price)
        except ValueError:
            print(f"⚠️ Invalid price for {row['name']}: '{raw_price}'")
            continue

        url = str(row['product-href']).strip() if pd.notna(row['product-href']) else ""
        rating = float(row['rating']) if pd.notna(row['rating']) else None

        try:
            insert_pricing(product_id, platform, price, url, rating)
            print(f"✅ Inserted pricing for: {product_name} on {platform}")
        except Error as e:
            print(f"❌ Error inserting pricing for {product_name}: {e}")

if __name__ == '__main__':
    load_and_insert_excel("clickandconnect_data.xlsx")
    print("✅ All data inserted successfully.")

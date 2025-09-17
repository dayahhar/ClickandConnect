import mysql.connector
from mysql.connector import Error

def connect():
    return mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="cnc_copy"
    )


import mysql.connector
from getpass import getpass


try:
    connection = mysql.connector.connect(
        host="127.0.0.1",
        port=3306,
        database="fpl_insight",
        user="fpl_user",
        password=getpass("MySQL password: ")
    )

    cursor = connection.cursor()

    cursor.execute("SHOW TABLES")

    tables = cursor.fetchall()

    print("\nPython database connection successful.")

    print("\nAvailable tables:")

    for table in tables:
        print(f"- {table[0]}")

    cursor.close()
    connection.close()

except mysql.connector.Error as error:
    print("Database connection failed.")
    print(error)
    raise SystemExit(1)
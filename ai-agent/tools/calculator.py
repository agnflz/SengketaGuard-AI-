
import csv
from pathlib import Path
from decimal import Decimal

# Lokasi folder utama ai-agent
BASE_DIR = Path(__file__).resolve().parent.parent

# Lokasi file CSV
CSV_FILE = BASE_DIR / "data" / "transaksi.csv"
print("Lokasi CSV :",CSV_FILE)
print("File tersedia:", CSV_FILE.exists())

def calculate_transaction(data):
    """
    Menghitung sales_amount,
    expected_payout, dan discrepancy_amount.
    """

    quantity = Decimal(data["quantity"])
    product_price = Decimal(data["product_price"])
    shipping_fee = Decimal(data["shipping_fee"])
    marketplace_fee = Decimal(data["marketplace_fee"])
    actual_payout = Decimal(data["actual_payout"])

    # 1. Menghitung total penjualan
    sales_amount = quantity * product_price

    # 2. Menghitung estimasi pencairan
    expected_payout = (
        sales_amount + shipping_fee - marketplace_fee
    )

    # 3. Menghitung selisih pencairan
    discrepancy_amount = expected_payout - actual_payout

    return {
        "order_id": data["order_id"],
        "product_name": data["product_name"],
        "sales_amount": sales_amount,
        "expected_payout": expected_payout,
        "actual_payout": actual_payout,
        "discrepancy_amount": discrepancy_amount
    }



def read_and_calculate():
    results = []

    if not CSV_FILE.exists():
        print("ERROR: File CSV tidak ditemukan!")
        return results

    with open(
        CSV_FILE,
        mode="r",
        newline="",
        encoding="utf-8-sig"
    ) as file:

        # Membaca CSV
        reader = csv.DictReader(
            line for line in file if line.strip()
        )

        # Memeriksa apakah header tersedia
        if not reader.fieldnames:
            print("ERROR: Header CSV tidak ditemukan!")
            return results

        # Membersihkan nama kolom
        reader.fieldnames = [
            header.strip().lower()
            for header in reader.fieldnames
        ]

        print("Kolom CSV terbaca:", reader.fieldnames)

        # Memeriksa kolom wajib
        required_columns = [
            "order_id",
            "product_name",
            "quantity",
            "product_price",
            "shipping_fee",
            "marketplace_fee",
            "actual_payout"
        ]

        missing = [
            col for col in required_columns
            if col not in reader.fieldnames
        ]

        if missing:
            print("ERROR: Kolom tidak ditemukan:", missing)
            return results

        # Menghitung setiap transaksi
        for row in reader:
            result = calculate_transaction(row)
            results.append(result)

    return results



def display_results(results):
    print("\n===== HASIL PERHITUNGAN SENGKETAGUARD =====")

    for result in results:
        print("\n--------------------------------")
        print("Order ID:", result["order_id"])
        print("Produk:", result["product_name"])

        print("Sales Amount: Rp", result["sales_amount"])
        print("Expected Payout: Rp", result["expected_payout"])
        print("Actual Payout: Rp", result["actual_payout"])

        print("Discrepancy Amount: Rp", result["discrepancy_amount"])

        if result["discrepancy_amount"] > 0:
            print("Status: Terdapat kekurangan pencairan")

        elif result["discrepancy_amount"] < 0:
            print("Status: Pencairan lebih besar dari estimasi")

        else:
            print("Status: Pencairan sesuai estimasi")


if __name__ == "__main__":
    transactions = read_and_calculate()

    if transactions:
        display_results(transactions)
        print("\nTotal transaksi dihitung:", len(transactions))

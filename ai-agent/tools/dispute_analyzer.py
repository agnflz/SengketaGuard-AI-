
# Mengambil fungsi perhitungan dari calculator.py
from .calculator import read_and_calculate


def analyze_dispute(transaction):
    """
    Menganalisis hasil perhitungan transaksi.
    """

    discrepancy = transaction["discrepancy_amount"]

    # Kondisi 1: Ada kekurangan pencairan
    if discrepancy > 0:
        status = "POTENSI KEKURANGAN PENCAIRAN"

        recommendation = (
            "Periksa rincian pencairan marketplace, "
            "biaya admin, dan bukti transaksi."
        )

    # Kondisi 2: Pencairan lebih besar
    elif discrepancy < 0:
        status = "POTENSI KELEBIHAN PENCAIRAN"

        recommendation = (
            "Periksa kembali rincian transaksi dan "
            "komponen biaya marketplace."
        )

    # Kondisi 3: Tidak ada selisih
    else:
        status = "SESUAI ESTIMASI"

        recommendation = (
            "Tidak ditemukan selisih berdasarkan "
            "rumus perhitungan saat ini."
        )

    return {
        "order_id": transaction["order_id"],
        "product_name": transaction["product_name"],
        "expected_payout": transaction["expected_payout"],
        "actual_payout": transaction["actual_payout"],
        "discrepancy_amount": discrepancy,
        "status": status,
        "recommendation": recommendation
    }


def run_analysis():

    # Mengambil hasil dari Calculator
    transactions = read_and_calculate()

    if not transactions:
        print("Tidak ada transaksi untuk dianalisis.")
        return

    print("\n===== HASIL ANALISIS SENGKETAGUARD =====")

    analyzed_transactions = []

    for transaction in transactions:

        # Menganalisis setiap transaksi
        result = analyze_dispute(transaction)

        analyzed_transactions.append(result)

        print("\n--------------------------------")
        print("Order ID:", result["order_id"])
        print("Produk:", result["product_name"])

        print("Status:", result["status"])

        print(
            "Selisih: Rp",
            result["discrepancy_amount"]
        )

        print(
            "Rekomendasi:",
            result["recommendation"]
        )

    print("\n===== RINGKASAN ANALISIS =====")

    total = len(analyzed_transactions)

    perlu_diperiksa = sum(
        1 for item in analyzed_transactions
        if item["discrepancy_amount"] > 0
    )

    sesuai = sum(
        1 for item in analyzed_transactions
        if item["discrepancy_amount"] == 0
    )

    print("Total transaksi:", total)
    print("Potensi kekurangan pencairan:", perlu_diperiksa)
    print("Sesuai estimasi:", sesuai)


if __name__ == "__main__":
    run_analysis()

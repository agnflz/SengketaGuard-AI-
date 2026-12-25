
from tools.calculator import read_and_calculate
from tools.dispute_analyzer import analyze_dispute

def generate_appeal(transaction):
    """
    Membuat draf pengajuan keberatan
    untuk transaksi yang memiliki potensi
    kekurangan pencairan.
    """

    # Mengambil hasil analisis transaksi
    result = analyze_dispute(transaction)

    # Mengambil nilai dari hasil analisis
    discrepancy = result["discrepancy_amount"]

    # Hanya membuat draf jika ada potensi kekurangan
    if discrepancy <= 0:
        return None

    order_id = result["order_id"]
    product_name = result["product_name"]
    expected_payout = result["expected_payout"]
    actual_payout = result["actual_payout"]

    appeal = f"""
===== DRAF PENGAJUAN KEBERATAN =====

Kepada Tim Customer Service Marketplace,

Saya ingin mengajukan permohonan pemeriksaan
terhadap transaksi berikut:

ID Pesanan       : {order_id}
Nama Produk      : {product_name}
Estimasi Pencairan: Rp{expected_payout:,.0f}
Pencairan Aktual : Rp{actual_payout:,.0f}
Selisih          : Rp{discrepancy:,.0f}

Berdasarkan perhitungan transaksi,
terdapat perbedaan antara estimasi pencairan
dan jumlah dana yang diterima.

Mohon dilakukan pemeriksaan terhadap rincian
pencairan, biaya administrasi, serta komponen
potongan lainnya pada transaksi tersebut.

Saya bersedia melampirkan bukti transaksi
untuk mendukung proses pemeriksaan.

Terima kasih.

Hormat saya,
Penjual
=====================================
"""

    return appeal


def main():

    # Mengambil seluruh transaksi dari CSV
    transactions = read_and_calculate()

    if not transactions:
        print("Tidak ada transaksi untuk dibuatkan draf.")
        return

    print("\n===== GENERATOR SURAT KEBERATAN =====")

    total_draft = 0

    for transaction in transactions:

        # Membuat draf berdasarkan transaksi
        draft = generate_appeal(transaction)

        if draft:
            print(draft)
            total_draft += 1

    print("\n===== RINGKASAN =====")
    print("Total transaksi:", len(transactions))
    print("Draf keberatan dibuat:", total_draft)


if __name__ == "__main__":
    main()

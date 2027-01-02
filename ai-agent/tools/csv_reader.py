
import pandas as pd

# Kolom yang wajib tersedia dalam CSV
KOLOM_WAJIB = [
    "order_id",
    "product_name",
    "quantity",
    "product_price",
    "shipping_fee",
    "marketplace_fee",
    "actual_payout"
]


def baca_transaksi(nama_file):

    try:
        # Membaca file CSV
        data = pd.read_csv(nama_file)

        print("=== PEMERIKSAAN DATA TRANSAKSI ===")

        # Memeriksa kolom CSV
        kolom_hilang = [
            kolom for kolom in KOLOM_WAJIB
            if kolom not in data.columns
        ]

        if kolom_hilang:
            print("Kolom tidak ditemukan:", kolom_hilang)
            return None

        # Memeriksa data kosong
        if data[KOLOM_WAJIB].isnull().any().any():
            print("Ada data kosong dalam CSV!")
            return None

        # Memeriksa format angka
        kolom_angka = [
            "quantity",
            "product_price",
            "shipping_fee",
            "marketplace_fee",
            "actual_payout"
        ]

        for kolom in kolom_angka:
            data[kolom] = pd.to_numeric(
                data[kolom], errors="coerce"
            )

        if data[kolom_angka].isnull().any().any():
            print("Ada nilai angka yang tidak valid!")
            return None

        if (data[kolom_angka] < 0).any().any():
            print("Ada nilai angka negatif!")
            return None

        if (data["quantity"] <= 0).any():
            print("Jumlah produk harus lebih dari nol!")
            return None

        print("CSV berhasil divalidasi!")
        print("Jumlah transaksi:", len(data))

        print("\n=== DATA TRANSAKSI ===")
        print(data.to_string(index=False))

        return data

    except FileNotFoundError:
        print("File CSV tidak ditemukan!")

    except pd.errors.EmptyDataError:
        print("File CSV kosong!")

    except Exception as error:
        print("Terjadi kesalahan:", error)

    return None


if __name__ == "__main__":

    data = baca_transaksi("data/transaksi.csv")

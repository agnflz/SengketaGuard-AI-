from reportlab.lib.pagesizes import A4
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.units import cm
from reportlab.lib import colors

from tools.calculator import read_and_calculate
from tools.dispute_analyzer import analyze_dispute

from pathlib import Path
import re
import uuid


def generate_pdf(transaction):

    # Analisis transaksi
    result = analyze_dispute(transaction)

    # PDF hanya dibuat untuk potensi kekurangan pencairan
    if result["discrepancy_amount"] <= 0:
        return None

    order_id = result["order_id"]

    # Menentukan folder utama AI Agent
    BASE_DIR = Path(__file__).resolve().parent.parent

    # Menentukan folder output
    OUTPUT_DIR = BASE_DIR / "output"
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    # Membersihkan ID pesanan untuk nama file
    safe_order_id = re.sub(
        r"[^A-Za-z0-9_-]",
        "_",
        str(order_id)
    )

    # Membuat nama file unik
    filename = str(
        OUTPUT_DIR / f"keberatan_{safe_order_id}_{uuid.uuid4().hex[:8]}.pdf"
    )

    # Membuat dokumen PDF
    pdf = SimpleDocTemplate(
        filename,
        pagesize=A4,
        rightMargin=2 * cm,
        leftMargin=2 * cm,
        topMargin=2 * cm,
        bottomMargin=2 * cm
    )

    styles = getSampleStyleSheet()

    title_style = ParagraphStyle(
        "CustomTitle",
        parent=styles["Title"],
        alignment=TA_CENTER,
        textColor=colors.darkblue
    )

    content = []

    # Judul dokumen
    content.append(
        Paragraph("DRAF PENGAJUAN KEBERATAN", title_style)
    )

    content.append(Spacer(1, 25))

    # Isi dokumen
    paragraphs = [
        "Kepada Tim Customer Service Marketplace,",
        "Saya ingin mengajukan permohonan pemeriksaan "
        "terhadap transaksi berikut:",
        f"ID Pesanan: {order_id}",
        f"Nama Produk: {result['product_name']}",
        f"Estimasi Pencairan: Rp{result['expected_payout']:,.0f}",
        f"Pencairan Aktual: Rp{result['actual_payout']:,.0f}",
        f"Selisih: Rp{result['discrepancy_amount']:,.0f}",
        "",
        "Berdasarkan perhitungan transaksi, terdapat "
        "perbedaan antara estimasi pencairan dan jumlah "
        "dana yang diterima.",
        "Mohon dilakukan pemeriksaan terhadap rincian "
        "pencairan, biaya administrasi, serta komponen "
        "potongan lainnya.",
        "Saya bersedia melampirkan bukti transaksi "
        "untuk mendukung proses pemeriksaan.",
        "",
        "Terima kasih.",
        "",
        "Hormat saya,",
        "Penjual"
    ]

    for paragraph in paragraphs:
        content.append(
            Paragraph(paragraph or "&nbsp;", styles["Normal"])
        )
        content.append(Spacer(1, 10))

    # Membuat file PDF
    pdf.build(content)

    return filename


def main():

    transactions = read_and_calculate()

    if not transactions:
        print("Tidak ada transaksi.")
        return

    print("\n===== PDF GENERATOR =====")

    total_pdf = 0

    for transaction in transactions:

        filename = generate_pdf(transaction)

        if filename:
            print("PDF berhasil dibuat:", filename)
            total_pdf += 1

    print("\nTotal PDF dibuat:", total_pdf)


if __name__ == "__main__":
    main()
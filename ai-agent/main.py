
from pathlib import Path

from fastapi import FastAPI
from pydantic import BaseModel
from fastapi.responses import FileResponse

from tools.calculator import calculate_transaction
from tools.dispute_analyzer import analyze_dispute
from tools.appeal_generator import generate_appeal
from tools.pdf_generator import generate_pdf


app = FastAPI(
    title="SengketaGuard AI Agent",
    description="API untuk analisis sengketa transaksi marketplace",
    version="1.0.0"
)


class Transaction(BaseModel):
    order_id: str
    product_name: str
    quantity: int
    product_price: float
    shipping_fee: float
    marketplace_fee: float
    actual_payout: float


@app.get("/")
def home():
    return {
        "success": True,
        "message": "SengketaGuard AI Agent berhasil dijalankan!"
    }


@app.post("/analyze")
def analyze(transaction: Transaction):
    transaction_data = transaction.model_dump()

    calculated = calculate_transaction(transaction_data)
    result = analyze_dispute(calculated)

    return {
        "success": True,
        "data": result
    }


@app.post("/appeal")
def create_appeal(transaction: Transaction):
    transaction_data = transaction.model_dump()

    calculated = calculate_transaction(transaction_data)
    draft = generate_appeal(calculated)

    if draft is None:
        return {
            "success": True,
            "message": "Tidak diperlukan draf keberatan.",
            "data": None
        }

    return {
        "success": True,
        "message": "Draf keberatan berhasil dibuat.",
        "data": {
            "draft": draft
        }
    }


@app.post("/pdf")
def create_pdf(transaction: Transaction):
    # Mengambil data transaksi
    transaction_data = transaction.model_dump()

    # Menghitung transaksi
    calculated = calculate_transaction(transaction_data)

    # Membuat PDF
    filename = generate_pdf(calculated)

    # Jika tidak ada potensi kekurangan pencairan
    if filename is None:
        return {
            "success": True,
            "message": "Tidak ada potensi kekurangan pencairan, PDF tidak dibuat.",
              "data": None
        }

    # Mengembalikan file PDF
    return FileResponse(
        path=filename,
        media_type="application/pdf",
        filename=Path(filename).name
    )
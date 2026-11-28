#!/usr/bin/env python
import argparse
import json
import shutil
import sys
import tempfile
import traceback
from pathlib import Path


MODULES = {
    "penerima": ("Raw_Penerima", "Penerima Manfaat"),
    "pelayanan": ("Raw_Pelayanan", "Pelayanan"),
    "skm": ("Raw_SKM", "SKM"),
}



def prepare_workbook(source_path, work_dir, module):
    """
    Membuat workbook kerja untuk satu modul.
    Sheet modul terpilih wajib tersedia.
    Sheet modul lain dikosongkan jika tersedia atau dibuat
    jika belum ada. Workbook asli tidak diubah.
    """
    from openpyxl import load_workbook

    if module not in MODULES and module != "all":
        raise RuntimeError(f"Modul tidak dikenal: {module}")

    target_path = work_dir / source_path.name
    shutil.copy2(source_path, target_path)

    if module == "all":
        return target_path

    selected_sheet = MODULES[module][0]
    workbook = load_workbook(target_path)

    try:
        # Sheet yang sedang diimpor wajib tersedia.
        if selected_sheet not in workbook.sheetnames:
            raise RuntimeError(
                f"Sheet wajib '{selected_sheet}' tidak ditemukan "
                f"pada workbook untuk modul '{module}'."
            )

        # Header placeholder mengikuti kolom yang benar-benar dipakai
        # oleh notebook. Dengan demikian, sheet modul lain tetap memiliki
        # struktur kolom tetapi tidak membawa baris data ke proses aktif.
        empty_headers = {
            "Raw_Penerima": [
                "Periode",
                "Kategori Penerima Manfaat",
                "Jumlah Penerima",
            ],
            "Raw_Pelayanan": [
                "Periode",
                "Nama Layanan",
                "Kecamatan",
                "Bidang",
                "Jumlah Permohonan",
                "Jumlah Selesai",
                "Jumlah Dalam Proses",
            ],
            "Raw_SKM": [
                "ID Responden",
                "Tanggal Survei",
                "Bulan",
                "Tahun",
                "Nama Layanan",
                "Bidang",
                "Jenis Kelamin",
                "Pendidikan",
                "U1 Persyaratan",
                "U2 Prosedur",
                "U3 Waktu Pelayanan",
                "U4 Biaya/Tarif",
                "U5 Produk Pelayanan",
                "U6 Kompetensi Pelaksana",
                "U7 Perilaku Pelaksana",
                "U8 Penanganan Pengaduan",
                "U9 Sarana Prasarana",
            ],
        }

        for sheet_name, headers in empty_headers.items():
            # Jangan mengubah isi sheet modul yang sedang diimpor.
            if sheet_name == selected_sheet:
                continue

            if sheet_name not in workbook.sheetnames:
                sheet = workbook.create_sheet(sheet_name)
            else:
                sheet = workbook[sheet_name]
                if sheet.max_row > 0:
                    sheet.delete_rows(1, sheet.max_row)

            # Sheet nonaktif memiliki header standar tanpa baris data.
            sheet.append(headers)

        workbook.save(target_path)

    finally:
        workbook.close()

    return target_path




def main():
    parser = argparse.ArgumentParser(
        description="Menjalankan notebook pengolahan data Dinsos dari CI4."
    )
    parser.add_argument("--input", required=True)
    parser.add_argument("--notebook", required=True)
    parser.add_argument("--output", required=True)
    parser.add_argument(
        "--module",
        choices=["all", "penerima", "pelayanan", "skm"],
        default="all",
        help="Modul yang diproses. Default: all."
    )
    args = parser.parse_args()

    input_path = Path(args.input).resolve()
    notebook_path = Path(args.notebook).resolve()
    output_path = Path(args.output).resolve()

    try:
        if not input_path.is_file():
            raise FileNotFoundError(f"File input tidak ditemukan: {input_path}")
        if not notebook_path.is_file():
            raise FileNotFoundError(f"Notebook tidak ditemukan: {notebook_path}")

        import nbformat
        from nbclient import NotebookClient

        if input_path.suffix.lower() not in (".xlsx", ".xlsm"):
            raise RuntimeError(
                "Runner saat ini menerima file Excel .xlsx atau .xlsm."
            )

        if args.module != "all":
            try:
                import openpyxl  # noqa: F401
            except ImportError as exc:
                raise RuntimeError(
                    "Dependensi openpyxl diperlukan untuk pemrosesan parsial."
                ) from exc

        notebook = nbformat.read(str(notebook_path), as_version=4)
        if len(notebook.cells) <= 112:
            raise RuntimeError(
                "Notebook tidak memiliki struktur cell yang diharapkan."
            )

        output_path.parent.mkdir(parents=True, exist_ok=True)

        # Workbook kerja dibuat di folder sementara; file unggahan tetap utuh.
        with tempfile.TemporaryDirectory(
            prefix="ci4_notebook_",
            dir=str(output_path.parent)
        ) as temp_name:
            work_dir = Path(temp_name)
            workbook_path = prepare_workbook(
                input_path, work_dir, args.module
            )

            config_source = f"""
from pathlib import Path

folder_data = Path({str(work_dir)!r})
nama_workbook_ci4 = {workbook_path.name!r}
modul_aktif_ci4 = {args.module!r}

konfigurasi_dataset = {{
    'penerima': {{
        'file': nama_workbook_ci4,
        'sheet': 'Raw_Penerima'
    }},
    'pelayanan': {{
        'file': nama_workbook_ci4,
        'sheet': 'Raw_Pelayanan'
    }},
    'skm': {{
        'file': nama_workbook_ci4,
        'sheet': 'Raw_SKM'
    }}
}}

for nama, konfigurasi in konfigurasi_dataset.items():
    lokasi = folder_data / konfigurasi['file']
    if not lokasi.exists():
        raise FileNotFoundError(
            f'File untuk dataset {{nama}} tidak ditemukan: {{lokasi}}'
        )
"""
            notebook.cells[4].source = config_source

            # Eksekusi cell dipilih berdasarkan modul. Cell EDA dan pemeriksaan
            # lintas-dataset dilewati; cell transformasi inti dipertahankan.
            common_cells = {2, 4, 6, 8, 34, 36, 38, 40, 42, 44, 48, 50, 52, 54, 56, 93}
            module_cells = {
                "penerima": {58, 60, 62, 77, 78, 80, 81, 86, 87},
                "pelayanan": {64, 66, 68, 70, 72, 74, 77, 78, 80, 81, 84, 86, 87},
                "skm": {95, 96, 101, 102, 103, 104},
                "all": set(range(0, 113)) - set(range(9, 32)),
            }

            if args.module == "all":
                selected_indexes = module_cells["all"]
            else:
                selected_indexes = common_cells | module_cells[args.module]

            selected_cells = []
            for index, cell in enumerate(notebook.cells[:113]):
                if index not in selected_indexes:
                    continue

                # Cell periode notebook aslinya mengolah dua dataset sekaligus.
                # Pada mode parsial, jalankan formula yang sama hanya untuk
                # dataframe modul yang dipilih.
                if index == 81 and args.module in {"penerima", "pelayanan"}:
                    target_df = "penerima" if args.module == "penerima" else "pelayanan"
                    cell.source = f"""df = {target_df}
hasil_periode = df["Periode"].apply(ekstrak_periode)
df[["Bulan", "Tahun", "Nomor_Bulan"]] = hasil_periode
print("Pembentukan variabel periode selesai.")"""

                if index == 86 and args.module in {"penerima", "pelayanan"}:
                    target_df = "penerima" if args.module == "penerima" else "pelayanan"
                    cell.source = f"""df = {target_df}
df["Periode_ID"] = (
    df["Tahun"].astype("Int64").astype(str) +
    df["Nomor_Bulan"].astype("Int64").astype(str).str.zfill(2)
)
print("Kolom Periode_ID berhasil dibuat.")"""

                if index == 87 and args.module in {"penerima", "pelayanan"}:
                    target_df = "penerima" if args.module == "penerima" else "pelayanan"
                    cell.source = f"""{target_df} = {target_df}.sort_values(
    by=["Tahun", "Nomor_Bulan"]
).reset_index(drop=True)
print("Dataset berhasil diurutkan berdasarkan periode.")"""

                selected_cells.append(cell)

            notebook.cells = selected_cells

            export_source = f"""
import json as _json
from pathlib import Path as _Path

_output_path_ci4 = _Path({str(output_path)!r})
_modul_aktif_ci4 = {args.module!r}
_nama_modul_ci4 = {{
    'penerima': 'Penerima Manfaat',
    'pelayanan': 'Pelayanan',
    'skm': 'SKM'
}}

_payload_ci4 = {{
    'success': True,
    'module': _modul_aktif_ci4,
    'datasets': {{}},
    'summary': {{}}
}}

for _nama_ci4, _df_ci4 in data_kerja.items():
    if (
        _modul_aktif_ci4 != 'all'
        and _nama_ci4 != _nama_modul_ci4[_modul_aktif_ci4]
    ):
        continue

    _records_ci4 = _json.loads(
        _df_ci4.to_json(
            orient='records',
            date_format='iso',
            force_ascii=False
        )
    )

    for _index_ci4, _record_ci4 in enumerate(_records_ci4, start=1):
        _record_ci4['_source_row_key'] = f'row-{{_index_ci4}}'

    _payload_ci4['datasets'][_nama_ci4] = _records_ci4
    _payload_ci4['summary'][_nama_ci4] = {{
        'rows': int(len(_df_ci4)),
        'columns': [str(_column_ci4) for _column_ci4 in _df_ci4.columns]
    }}

_output_path_ci4.parent.mkdir(parents=True, exist_ok=True)
_output_path_ci4.write_text(
    _json.dumps(_payload_ci4, ensure_ascii=False, allow_nan=False),
    encoding='utf-8'
)
print('CI4_JSON_EXPORT_OK')
"""
            notebook.cells.append(nbformat.v4.new_code_cell(source=export_source))

            client = NotebookClient(
                notebook,
                timeout=900,
                kernel_name="python3",
                resources={"metadata": {"path": str(notebook_path.parent)}},
                allow_errors=False
            )
            client.execute()

        if not output_path.is_file():
            raise RuntimeError("Notebook selesai tetapi JSON output tidak terbentuk.")

        result = json.loads(output_path.read_text(encoding="utf-8"))
        if not result.get("success"):
            raise RuntimeError(result.get("error", "Hasil pengolahan tidak valid."))
        if not isinstance(result.get("datasets"), dict):
            raise RuntimeError("Format datasets pada JSON tidak valid.")
        if not isinstance(result.get("summary"), dict):
            raise RuntimeError("Format summary pada JSON tidak valid.")

        expected_dataset = (
            MODULES[args.module][1] if args.module != "all" else None
        )
        if expected_dataset and list(result["datasets"].keys()) != [expected_dataset]:
            raise RuntimeError(
                "Hasil notebook tidak sesuai modul yang diminta."
            )

        print(json.dumps(
            {
                "success": True,
                "module": result.get("module"),
                "summary": result["summary"]
            },
            ensure_ascii=False
        ))
        return 0

    except Exception as exc:
        error_result = {
            "success": False,
            "error": str(exc),
            "type": type(exc).__name__,
            "trace": traceback.format_exc()
        }
        output_path.parent.mkdir(parents=True, exist_ok=True)
        output_path.write_text(
            json.dumps(error_result, ensure_ascii=False, indent=2),
            encoding="utf-8"
        )
        print(traceback.format_exc(), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())

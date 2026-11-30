# Dokumentasi Diagram Barber-Johnson & Matriks Indikator Tahunan

## 1. Deskripsi Singkat
Modul visualisasi **Diagram Barber-Johnson** memetakan 4 parameter utama efisiensi tempat tidur rawat inap (BOR, ALOS, TOI, BTO) dalam satu bidang koordinat Cartesius pada rute `/laporan-indikator`. Membantu manajemen mengevaluasi apakah utilisasi tempat tidur berada di dalam **Daerah Efisiensi** atau mengalami *under-utilization* / *overcrowded*.

## 2. Model Matematis Barber-Johnson
- **Sumbu X**: $TOI$ (Turn Over Interval, dalam hari).
- **Sumbu Y**: $ALOS$ (Average Length of Stay, dalam hari).
- **Garis BOR**: Garis linier dari $(0,0)$ dengan persamaan $ALOS = \frac{BOR}{100 - BOR} \times TOI$.
  - Batas Bawah Efisiensi: $BOR = 75\%$ ($ALOS = 3 \times TOI$).
  - Batas Atas Efisiensi: $BOR = 85\%$ ($ALOS = 5.667 \times TOI$).
  - Garis Bantu Opsional: $BOR = 50\%$, $70\%$, $90\%$.
- **Garis BTO**: $ALOS + TOI = \frac{t}{BTO}$ di mana $t = 365$ atau $366$ hari. Batas minimal $BTO \ge 30$ kali/tahun ($ALOS + TOI \le 12.167$).
- **Daerah Efisiensi**: Poligon perpotongan yang dibatasi oleh:
  1. $BOR \ge 75\%$ dan $BOR \le 85\%$
  2. $TOI$ antara $1$ s.d. $3$ hari
  3. $ALOS \ge 3$ hari dan $BTO \ge 30$ kali/tahun
- Titik sudut daerah: $(1, 3) \to (1, 5.67) \to (1.83, 10.34) \to (3, 9.17) \to (3, 9.0) \to (1, 3)$.

## 3. Komponen & Fitur
1. **Mode Tampilan Ganda**:
   - `Tren Waktu Bulanan`: Grafik deret waktu garis/batang bulanan dengan batas acuan Depkes RI vs Barber-Johnson.
   - `Diagram Barber-Johnson`: Diagram Cartesius interaktif dengan poligon daerah efisiensi, garis bantu BOR/TOI, titik sebaran bulanan, dan titik tahunan emas.
2. **Kartu KPI Eksekutif**:
   - Status Efisiensi Tahunan (Masuk / Di Luar Daerah Efisiensi).
   - Kepatuhan Bulan Efisien ($X$ dari 12 Bulan, $Y\%$).
   - Diagnosa Operasional (Under-utilization / Overcrowded / Seimbang).
   - Standar Acuan Parameter Barber-Johnson.
3. **Tabel Evaluasi & Diagnosa**:
   - Rekap 12 bulan dan total tahunan dengan badge status dan catatan penyebab ketidakefisienan.
4. **Cetak PDF Data (DomPDF)**:
   - Template landscape A4 formal (`indicator-matrix-pdf`) dengan matriks 6 indikator, evaluasi kepatuhan Barber-Johnson, dan tanda tangan pengesahan resmi.

## 4. File Terkait
- Komponen Livewire: `app/Livewire/IndicatorMatrix/Index.php`
- Antarmuka Blade: `resources/views/pages/indicator-matrix/index.blade.php`
- Template Cetak PDF: `resources/views/reports/indicator-matrix-pdf.blade.php`
- Automated Feature Test: `tests/Feature/IndicatorMatrixBarberJohnsonTest.php`

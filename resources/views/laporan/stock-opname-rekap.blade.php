<x-laporan.layout :title="'Laporan Rekap Stock Opname'">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Opname</th>
                <th>Kode</th>
                <th>Nama Aset</th>
                <th>Stok Fisik</th>
                <th>Stok Sistem</th>
                <th>Selisih</th>
                <th>Diinput Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $i => $row)
            @php
            $selisih = $row->selisih;
            $selisihColor = $selisih < 0 ? '#dc2626' : ($selisih > 0 ? '#d97706' : '#16a34a');
            $selisihText = ($selisih > 0 ? '+' : '') . $selisih;
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row->stockOpname->tanggal->format('d/m/Y') }}</td>
                <td>{{ $row->asset->code ?? '-' }}</td>
                <td>{{ $row->asset->name ?? '-' }}</td>
                <td style="text-align: center;">{{ $row->stok_fisik }}</td>
                <td style="text-align: center;">{{ $row->stok_sistem }}</td>
                <td style="text-align: center; font-weight: bold; color: {{ $selisihColor }};">
                    {{ $selisihText }}
                </td>
                <td>{{ $row->stockOpname->creator->name ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center;color:#888;">Tidak ada data</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" style="text-align:right;font-weight:bold;padding-top:8px;">Total:</td>
                <td style="font-weight:bold;">{{ $data->count() }} item</td>
            </tr>
        </tfoot>
    </table>

    <div style="margin-top: 12px; font-size: 11px; color: #555;">
        <strong>Keterangan Selisih:</strong>
        <span style="color: #16a34a; margin-left: 8px;">■ 0 = Sesuai</span>
        <span style="color: #d97706; margin-left: 8px;">■ Positif = Stok fisik lebih banyak</span>
        <span style="color: #dc2626; margin-left: 8px;">■ Negatif = Stok fisik kurang</span>
    </div>
</x-laporan.layout>

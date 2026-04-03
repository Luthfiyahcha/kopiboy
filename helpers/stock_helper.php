<?php
/**
 * Stock Helper Functions
 * Helper functions untuk konversi dan format stok bahan baku
 */

/**
 * Konversi dari kemasan + sisa ke satuan dasar
 * 
 * @param int $kemasan Jumlah kemasan utuh
 * @param int $sisa Sisa dalam satuan dasar
 * @param int $isi_kemasan Isi per kemasan
 * @return int Total dalam satuan dasar
 * 
 * Contoh: konversiKeStokDasar(3, 650, 750) = 2900 ml
 *         (3 botol × 750ml) + 650ml = 2900ml
 */
function konversiKeStokDasar($kemasan, $sisa, $isi_kemasan) {
    return ($kemasan * $isi_kemasan) + $sisa;
}

/**
 * Konversi dari satuan dasar ke kemasan + sisa
 * 
 * @param int $total_stok Total stok dalam satuan dasar
 * @param int $isi_kemasan Isi per kemasan
 * @return array ['kemasan' => int, 'sisa' => int]
 * 
 * Contoh: konversiDariStokDasar(2900, 750) = ['kemasan' => 3, 'sisa' => 650]
 *         2900ml = 3 botol + 650ml
 */
function konversiDariStokDasar($total_stok, $isi_kemasan) {
    if ($isi_kemasan <= 0) {
        return ['kemasan' => 0, 'sisa' => $total_stok];
    }
    
    return [
        'kemasan' => floor($total_stok / $isi_kemasan),
        'sisa' => $total_stok % $isi_kemasan
    ];
}

/**
 * Format tampilan stok human-friendly
 * 
 * @param int $total_stok Total stok dalam satuan dasar
 * @param array $bahan Data bahan baku (harus ada: isi_kemasan, nama_kemasan, satuan_dasar)
 * @param bool $show_total Tampilkan total dalam satuan dasar (default: false)
 * @return string Format: "3 botol + 650 ml" atau "2.900 ml"
 * 
 * Contoh:
 * - formatStokDisplay(2900, ['isi_kemasan'=>750, 'nama_kemasan'=>'botol', 'satuan_dasar'=>'ml'])
 *   = "3 botol + 650 ml"
 * - formatStokDisplay(750, ['isi_kemasan'=>750, 'nama_kemasan'=>'botol', 'satuan_dasar'=>'ml'])
 *   = "1 botol"
 * - formatStokDisplay(500, ['isi_kemasan'=>750, 'nama_kemasan'=>'botol', 'satuan_dasar'=>'ml'])
 *   = "500 ml"
 */
function formatStokDisplay($total_stok, $bahan, $show_total = false) {
    if (!isset($bahan['isi_kemasan']) || $bahan['isi_kemasan'] <= 0) {
        return number_format((float)$total_stok) . ' ' . ($bahan['satuan_dasar'] ?? '');
    }

    $konversi = konversiDariStokDasar($total_stok, $bahan['isi_kemasan']);
    $result = '';
    
    // Prioritaskan satuan_nama dari tabel 'satuan', jika tidak ada baru pakai nama_kemasan
    $kemasanLabel = !empty($bahan['satuan_nama']) ? $bahan['satuan_nama'] : $bahan['nama_kemasan'];
    
    // Jika ada kemasan utuh dan sisa
    if ($konversi['kemasan'] > 0 && $konversi['sisa'] > 0) {
        $result = number_format($konversi['kemasan']) . ' ' . $kemasanLabel . 
                  ' + ' . number_format($konversi['sisa']) . ' ' . $bahan['satuan_dasar'];
    } 
    // Jika hanya kemasan utuh
    elseif ($konversi['kemasan'] > 0) {
        $result = number_format($konversi['kemasan']) . ' ' . $kemasanLabel;
    } 
    // Jika hanya sisa (tidak ada kemasan utuh)
    else {
        $result = number_format($total_stok) . ' ' . $bahan['satuan_dasar'];
    }
    
    // Tambahkan total jika diminta
    if ($show_total && $konversi['kemasan'] > 0) {
        $result .= ' <span class="text-xs text-gray-500">(' . number_format($total_stok) . ' ' . $bahan['satuan_dasar'] . ')</span>';
    }
    
    return $result;
}

/**
 * Validasi input stok
 * 
 * @param int $kemasan Jumlah kemasan
 * @param int $sisa Sisa dalam satuan dasar
 * @param int $isi_kemasan Isi per kemasan
 * @param string $satuan_dasar Satuan dasar (gram/ml/pcs)
 * @return array ['valid' => bool, 'message' => string]
 */
function validasiInputStok($kemasan, $sisa, $isi_kemasan, $satuan_dasar) {
    // Kemasan harus >= 0
    if ($kemasan < 0) {
        return [
            'valid' => false,
            'message' => 'Jumlah kemasan tidak boleh negatif'
        ];
    }
    
    // Sisa harus >= 0
    if ($sisa < 0) {
        return [
            'valid' => false,
            'message' => 'Sisa tidak boleh negatif'
        ];
    }
    
    // Sisa tidak boleh lebih besar dari isi kemasan
    if ($sisa >= $isi_kemasan) {
        return [
            'valid' => false,
            'message' => "Sisa tidak boleh >= $isi_kemasan $satuan_dasar (1 kemasan penuh). Gunakan kemasan utuh."
        ];
    }
    
    return [
        'valid' => true,
        'message' => 'Valid'
    ];
}

/**
 * Hitung nilai bahan dari stok
 * 
 * @param int $total_stok Total stok dalam satuan dasar
 * @param float $harga_per_satuan Harga per satuan dasar
 * @return float Nilai total
 */
function hitungNilaiBahan($total_stok, $harga_per_satuan) {
    return $total_stok * $harga_per_satuan;
}

/**
 * Get satuan dasar berdasarkan jenis bahan
 * 
 * @param string $jenis_bahan padat/cair/unit
 * @return string gram/ml/pcs
 */
function getSatuanDasar($jenis_bahan) {
    $mapping = [
        'padat' => 'gram',
        'cair' => 'ml',
        'unit' => 'pcs'
    ];
    
    return $mapping[$jenis_bahan] ?? 'gram';
}

/**
 * Get nama kemasan default berdasarkan jenis bahan
 * 
 * @param string $jenis_bahan padat/cair/unit
 * @return string
 */
function getKemasanDefault($jenis_bahan) {
    $mapping = [
        'padat' => 'kg',
        'cair' => 'botol',
        'unit' => 'pack'
    ];
    
    return $mapping[$jenis_bahan] ?? 'kg';
}

/**
 * Get isi kemasan default berdasarkan jenis bahan
 * 
 * @param string $jenis_bahan padat/cair/unit
 * @return int
 */
function getIsiKemasanDefault($jenis_bahan) {
    $mapping = [
        'padat' => 1000,  // 1 kg = 1000 gram
        'cair' => 750,    // 1 botol = 750 ml
        'unit' => 1       // 1 pack = 1 pcs
    ];
    
    return $mapping[$jenis_bahan] ?? 1000;
}

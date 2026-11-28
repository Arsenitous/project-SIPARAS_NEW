const ONES = [
  '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
  'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh',
  'Sebelas', 'Dua Belas', 'Tiga Belas', 'Empat Belas', 'Lima Belas',
  'Enam Belas', 'Tujuh Belas', 'Delapan Belas', 'Sembilan Belas',
];

const TENS = [
  '', '', 'Dua Puluh', 'Tiga Puluh', 'Empat Puluh', 'Lima Puluh',
  'Enam Puluh', 'Tujuh Puluh', 'Delapan Puluh', 'Sembilan Puluh',
];

function spell(n) {
  if (n < 0) return 'Minus ' + spell(Math.abs(n));
  if (n < 20) return ONES[n];
  if (n < 100) {
    return TENS[Math.floor(n / 10)] + (n % 10 !== 0 ? ' ' + ONES[n % 10] : '');
  }
  if (n < 200) {
    return 'Seratus' + (n - 100 !== 0 ? ' ' + spell(n - 100) : '');
  }
  if (n < 1000) {
    return ONES[Math.floor(n / 100)] + ' Ratus' + (n % 100 !== 0 ? ' ' + spell(n % 100) : '');
  }
  if (n < 2000) {
    return 'Seribu' + (n - 1000 !== 0 ? ' ' + spell(n - 1000) : '');
  }
  if (n < 1_000_000) {
    return spell(Math.floor(n / 1000)) + ' Ribu' + (n % 1000 !== 0 ? ' ' + spell(n % 1000) : '');
  }
  if (n < 1_000_000_000) {
    return spell(Math.floor(n / 1_000_000)) + ' Juta' + (n % 1_000_000 !== 0 ? ' ' + spell(n % 1_000_000) : '');
  }
  if (n < 1_000_000_000_000) {
    return spell(Math.floor(n / 1_000_000_000)) + ' Miliar' + (n % 1_000_000_000 !== 0 ? ' ' + spell(n % 1_000_000_000) : '');
  }
  return spell(Math.floor(n / 1_000_000_000_000)) + ' Triliun' + (n % 1_000_000_000_000 !== 0 ? ' ' + spell(n % 1_000_000_000_000) : '');
}

export function terbilangRupiah(amount) {
  const num = Math.round(Number(amount) || 0);
  if (num === 0) return '(Nol Rupiah)';
  return `(${spell(num).trim()} Rupiah)`;
}


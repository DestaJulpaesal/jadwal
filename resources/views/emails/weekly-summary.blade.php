<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Ringkasan mingguan</title></head>
<body style="margin:0;background:#f6f3ff;color:#1d2925;font-family:Arial,sans-serif;line-height:1.6">
    <main style="max-width:640px;margin:0 auto;padding:24px">
        <section style="background:#fff;border:1px solid #dce4df;border-radius:12px;padding:24px">
            <p style="color:#5b48c8;font-weight:bold;margin:0">Jadwal Harian</p>
            <h1 style="font-size:24px;margin:8px 0">Halo, {{ $name }}</h1>
            <p style="color:#52615b;margin:0 0 24px">
                {{ $summary['start']->translatedFormat('j M') }}–{{ $summary['end']->translatedFormat('j M Y') }}
            </p>
            <p style="font-size:16px;font-weight:bold">{{ $summary['insight'] }}</p>
            <h2 style="font-size:18px">Performa minggu lalu</h2>
            <p>{{ $summary['completed_tasks'] }} tugas selesai · {{ $summary['habit_done'] }} catatan kebiasaan selesai</p>
            @if (! $hideFinancialAmounts)
                <p>Pengeluaran {{ \App\Support\Rupiah::format($summary['expense']) }} · Pemasukan {{ \App\Support\Rupiah::format($summary['income']) }}</p>
            @endif
            @if ($summary['goals'] !== [])
                <h2 style="font-size:18px;margin-top:24px">Target aktif</h2>
                @foreach ($summary['goals'] as $goal)
                    <p style="border-top:1px solid #dce4df;padding-top:10px">{{ $goal['title'] }} — {{ $goal['percent'] }}%</p>
                @endforeach
            @endif
        </section>
        <p style="color:#52615b;font-size:13px;text-align:center;margin-top:16px">Kamu dapat mengubah atau mematikan ringkasan mingguan dari Pengaturan.</p>
    </main>
</body>
</html>

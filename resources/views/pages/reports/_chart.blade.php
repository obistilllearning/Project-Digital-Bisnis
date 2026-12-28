{{-- Muat Chart.js sekali + helper warna/format yang mengikuti tema. --}}
@once
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            window.ReportChart = {
                palette: ['#3B82F6', '#10B981', '#F59E0B', '#EC4899', '#8B5CF6', '#14B8A6', '#EF4444'],
                rupiah: v => 'Rp ' + Number(v).toLocaleString('id-ID'),
                short: v => v >= 1e6 ? (v / 1e6).toLocaleString('id-ID', {maximumFractionDigits: 1}) + ' jt' : (v >= 1e3 ? (v / 1e3).toLocaleString('id-ID') + ' rb' : v),
                init() {
                    const dark = document.body.dataset.theme === 'dark';
                    Chart.defaults.color = dark ? '#CBD5E1' : '#4B5563';
                    Chart.defaults.borderColor = dark ? '#334155' : '#E5E7EB';
                    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
                    Chart.defaults.maintainAspectRatio = false;
                },
            };
            ReportChart.init();
        </script>
    @endpush
@endonce

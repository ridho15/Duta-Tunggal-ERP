<?php

describe('BalanceSheetPage JavaScript Tests', function () {

    it('renders the page with modern CSS classes', function () {
        // Test that the page renders with modern card styling
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('modern-card')
                ->assertSee('summary-card')
                ->assertSee('filter-section')
                ->assertSee('section-header assets')
                ->assertSee('section-header liabilities')
                ->assertSee('section-header equity');
    });

    it('includes proper CSS for modern design', function () {
        $response = $this->get('/balance-sheet-page');

        // Check for modern CSS classes
        $response->assertSee('.modern-card')
                ->assertSee('.summary-card')
                ->assertSee('.filter-section')
                ->assertSee('.section-header')
                ->assertSee('.account-row')
                ->assertSee('.account-code')
                ->assertSee('.account-balance');
    });

    it('displays icons in section headers', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('🏦 ASET (ASSETS)')
                ->assertSee('📋 KEWAJIBAN (LIABILITIES)')
                ->assertSee('🏛️ EKUITAS (EQUITY)');
    });

    it('shows icons in summary cards', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('💰') // Assets icon
                ->assertSee('📊') // Liabilities icon
                ->assertSee('🏛️') // Equity icon
                ->assertSee('📈'); // Ratio icon
    });

    it('displays icons in subsection headers', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('💵 Aset Lancar')
                ->assertSee('💳 Kewajiban Lancar')
                ->assertSee('🏦 TOTAL ASET')
                ->assertSee('📊 TOTAL KEWAJIBAN')
                ->assertSee('⚖️ TOTAL KEWAJIBAN & EKUITAS');
    });

    it('includes emoji icons in filter section', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('📅 Tanggal Neraca')
                ->assertSee('🏢 Cabang')
                ->assertSee('🌐 Semua Cabang')
                ->assertSee('⚙️ Opsi');
    });

    it('shows export button icons', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('📄 Export PDF')
                ->assertSee('📊 Export Excel')
                ->assertSee('🖨️ Print');
    });

    it('displays balance check with emoji', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('✅') // Balanced indicator
                ->assertSee('Neraca Seimbang');
    });

    it('includes proper CSS animations and transitions', function () {
        $response = $this->get('/balance-sheet-page');

        // Check for CSS animations
        $response->assertSee('transition:')
                ->assertSee('transform:')
                ->assertSee('hover:')
                ->assertSee('keyframes');
    });

    it('has responsive design CSS', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('@media (max-width: 768px)')
                ->assertSee('grid-template-columns: repeat(auto-fit')
                ->assertSee('flex-direction: column');
    });

    it('includes gradient backgrounds', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('linear-gradient')
                ->assertSee('135deg');
    });

    it('has proper box shadows for modern look', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('box-shadow:')
                ->assertSee('rgba(');
    });

    it('includes monospace font for account codes', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('font-family:')
                ->assertSee('Monaco')
                ->assertSee('monospace');
    });

    it('displays account codes with proper styling', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('account-code')
                ->assertSee('font-weight: 600');
    });

    it('includes hover effects for interactive elements', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('cursor: pointer')
                ->assertSee('hover:')
                ->assertSee('scale(');
    });

    it('has proper color scheme for different sections', function () {
        $response = $this->get('/balance-sheet-page');

        // Assets colors (green)
        $response->assertSee('#10b981')
                ->assertSee('#059669')
                // Liabilities colors (orange)
                ->assertSee('#f59e0b')
                ->assertSee('#d97706')
                // Equity colors (blue)
                ->assertSee('#3b82f6')
                ->assertSee('#2563eb');
    });

    it('includes shimmer animation for section headers', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('shimmer')
                ->assertSee('keyframes shimmer')
                ->assertSee('translateX(-100%)')
                ->assertSee('translateX(100%)');
    });

    it('has loading shimmer effect CSS', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('loading-shimmer')
                ->assertSee('background-size: 200% 100%')
                ->assertSee('animation: loading');
    });

    it('includes proper focus states for form inputs', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('focus:')
                ->assertSee('border-color:')
                ->assertSee('ring');
    });

    it('displays retained earnings with RE code', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('RE')
                ->assertSee('Laba Ditahan');
    });

    it('includes proper print styles', function () {
        $response = $this->get('/balance-sheet-page');

        $response->assertSee('@media print')
                ->assertSee('display: none !important')
                ->assertSee('page-break-inside: avoid');
    });

});
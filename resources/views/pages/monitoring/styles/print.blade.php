        .monitoring-print-actions{display:flex;justify-content:flex-end;margin:8px 0}
        .monitoring-print-button{border:0;border-radius:8px;background:#1d4ed8;padding:9px 16px;color:#fff;font:700 13px Poppins,sans-serif;cursor:pointer}
        @media print{
            @page{size:landscape;margin:10mm}
            body>header,body>nav,body>footer,.faq-section,.monitoring-year-bar,.pumk-bri-filter-bar,.monitoring-print-actions,.monitoring-print-button,.report-download,.pumk-map-actions,.pumk-map-toggle{display:none!important}
            .tjsl-report-section,.pumk-section{padding:0!important;background:#fff!important}
            .container-site{max-width:none!important;padding:0!important}
            .tjsl-report-frame,.pumk-report-frame{border:1px solid #111!important;padding:10px!important}
            .report-grid{grid-template-columns:repeat(3,minmax(0,1fr));grid-template-areas:"summary pillar tpb" "gauge pillar tpb" "priority priority regions";gap:8px}
            .report-regions-content{grid-template-columns:1fr 1fr;height:auto}
            .pumk-bri-summary,.pumk-live-summary{grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
            .pumk-bri-primary{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
            .pumk-bri-lower,.pumk-bri-data-grid,.pumk-primary-grid,.pumk-secondary-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .pumk-bri-primary .pumk-bri-card:first-child,.pumk-primary-grid .pumk-card:first-child{grid-column:auto}
            .report-card,.pumk-card,.pumk-bri-card,.pumk-total-card,.pumk-bri-summary-card{break-inside:avoid;box-shadow:none}
            .report-table-wrap,.pumk-map-table-wrap{overflow:visible!important}
            .report-table,.pumk-map-table{width:100%;min-width:0!important;font-size:8px}
            .report-table thead,.pumk-map-table thead{display:table-header-group}
            .report-table tr,.pumk-map-table tr{break-inside:avoid}
            .report-chart,.pumk-chart,.pumk-wide-chart,.pumk-bri-chart,.region-chart{break-inside:avoid}
            .pumk-bri-chart{height:210px}
            .pumk-bri-map{height:210px}
            canvas,.leaflet-container{-webkit-print-color-adjust:exact;print-color-adjust:exact}
            .report-card,.pumk-card,.pumk-bri-card,.report-table th,.pumk-map-table th{-webkit-print-color-adjust:exact;print-color-adjust:exact}
        }

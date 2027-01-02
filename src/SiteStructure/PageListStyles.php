<?php

namespace Hexa\PluginCore\SiteStructure;

/** The styles of the page list, printed once per page. */
final class PageListStyles {
    /** The style block the first time it is asked for, then nothing. */
    public static function html(): string {
        static $printed = false;
        if ( $printed ) {
            return '';
        }
        $printed = true;

        return '<style>
            .hpc-sp-intro h3{margin:0 0 4px;font-size:16px}
            .hpc-sp-intro p{margin:0 0 20px;color:#50575e;max-width:760px}
            .hpc-sp-section-group{margin:0 0 24px}
            .hpc-sp-group-title{margin:0 0 8px;font-size:14px}
            .hpc-sp-group-title span{margin-left:6px;font-weight:400;font-size:12px;color:#646970}
            .hpc-sp-list{border:1px solid #dcdcde;border-radius:8px;background:#fff;overflow:hidden}
            .hpc-sp{border-top:1px solid #f0f0f1;padding:14px 18px}
            .hpc-sp:first-child{border-top:0}
            .hpc-sp-head{display:grid;grid-template-columns:auto minmax(0,1fr) 260px 130px;gap:18px;align-items:center}
            .hpc-sp-name strong{font-size:14px;color:#1d2327}
            .hpc-sp-path{margin-top:2px;color:#646970;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .hpc-sp-path a{color:#646970;text-decoration:none}
            .hpc-sp-path a:hover{color:#2271b1;text-decoration:underline}
            .hpc-sp-under{margin-left:8px;padding-left:8px;border-left:1px solid #dcdcde}
            .hpc-sp-toggle{margin:4px 0 0;padding:0;border:0;background:none;color:#2271b1;font-size:12px;font-weight:600;cursor:pointer}
            .hpc-sp-toggle::before{content:"";display:inline-block;margin-right:6px;border-style:solid;border-width:4px 0 4px 6px;border-color:transparent transparent transparent currentColor;transition:transform .15s}
            .hpc-sp-toggle[aria-expanded="true"]::before{transform:rotate(90deg)}
            .hpc-sp-state{display:flex;flex-direction:column;align-items:flex-start;gap:4px;min-width:0}
            .hpc-sp-missing-line{max-width:100%;color:#8a4b0f;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .hpc-sp-primary{text-align:right}
            .hpc-sp-primary .button{min-width:110px;text-align:center}
            .hpc-sp-newtab span{margin-left:4px}
            .hpc-sp.is-off .hpc-sp-name,.hpc-sp.is-off .hpc-sp-status,.hpc-sp.is-off .hpc-sp-missing-line{opacity:.55}
            .hpc-sp.is-off{background:#fafafa}
            .hpc-sp-disclaimer{max-width:100%;color:#50575e;font-size:12px;line-height:1.4;white-space:normal}
            .hpc-sp-disclaimer[hidden]{display:none}
            .hpc-sp.is-unavailable .hpc-sp-switch{cursor:not-allowed;opacity:.5}
            .hpc-sp.is-off .hpc-sp-primary{visibility:hidden}
            .hpc-sp-switch{position:relative;display:inline-block;width:36px;height:20px;cursor:pointer}
            .hpc-sp-switch input{position:absolute;opacity:0;width:0;height:0;margin:0;border:0;padding:0;-webkit-appearance:none;appearance:none;pointer-events:none}
            .hpc-sp-switch span{position:absolute;inset:0;border-radius:20px;background:#c3c4c7;transition:background .15s}
            .hpc-sp-switch span::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.25);transition:transform .15s}
            .hpc-sp-switch input:checked + span{background:#2271b1}
            .hpc-sp-switch input:checked + span::after{transform:translateX(16px)}
            .hpc-sp-switch input:focus-visible + span{outline:2px solid #2271b1;outline-offset:2px}
            .hpc-sp-status{display:inline-block;padding:1px 8px;border-radius:10px;font-size:11px;font-weight:600;line-height:18px}
            .hpc-sp-status--on{background:#e7f6ec;color:#16632d}
            .hpc-sp-status--off{background:#fcf0e3;color:#8a4b0f}
            .hpc-sp-status--muted{background:#f0f0f1;color:#50575e}
            .hpc-sp-status--design{background:#eef2ff;color:#3730a3;margin-left:6px;vertical-align:1px}
            .hpc-sp-body[hidden]{display:none}
            .hpc-sp-body{display:grid;gap:0;margin:14px 0 0;border:1px solid #dcdcde;border-radius:6px;overflow:hidden}
            .hpc-sp-linkrow{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
            .hpc-sp-linkrow select{min-width:280px}
            .hpc-site-page-actions{display:inline-flex;gap:6px;flex-wrap:wrap}
            .hpc-site-page-actions .hpc-delete-page{color:#b32d2e;border-color:#e6b6b6}
            .hpc-page-detail-wrap{margin-top:10px}
            .hpc-sp-facts{display:grid;gap:6px;margin:0;max-width:900px}
            .hpc-sp-facts li{display:grid;grid-template-columns:170px minmax(0,1fr);gap:12px;margin:0;font-size:13px}
            .hpc-sp-facts li span{color:#646970}
            .hpc-sp-facts strong{font-weight:600;word-break:break-word}
            .hpc-sp-missing{color:#8a4b0f}
            .hpc-sp-shortcodes{margin:0 0 24px;padding:12px 16px;background:#fff;border:1px solid #dcdcde;border-radius:8px}
            .hpc-sp-shortcodes > summary{cursor:pointer;font-size:14px;font-weight:600}
            .hpc-sp-shortcodes[open] > summary{margin-bottom:12px}
            .hpc-sp-part{padding:14px 16px;background:#f6f7f7;border-top:1px solid #dcdcde}
            .hpc-sp-part:first-child{border-top:0}
            .hpc-sp-part h5{margin:0 0 4px;font-size:13px;color:#1d2327}
            .hpc-sp-note{margin:0 0 10px;color:#646970;font-size:12px}
            .hpc-sp-preview{max-height:320px;overflow:auto;padding:14px 16px;background:#fff;border:1px solid #dcdcde;border-radius:6px}
            .hpc-sp-preview > :first-child{margin-top:0}
            .hpc-sp-preview > :last-child{margin-bottom:0}
            .hpc-template-editor textarea{display:block;width:100%;font-family:Menlo,Consolas,monospace;font-size:12px}
            .hpc-sp-save{display:flex;align-items:center;gap:8px;margin:10px 0 0}
            .hpc-template-status{font-size:12px;color:#646970}
            .hpc-page-detail-wrap .hws-pages-detail{display:flex;flex-wrap:wrap;gap:6px 20px;font-size:13px}
            @media (max-width:960px){.hpc-sp-head{grid-template-columns:auto minmax(0,1fr)}.hpc-sp-state,.hpc-sp-primary{grid-column:2}.hpc-sp-primary{text-align:left}}
        </style>';
    }
}

<?php
/**
 * Správa — Zmeny (od verzie 3.7.1): prehľad všetkých vydaní appky podľa generácií.
 * Len pre admina. Stránka má vlastný vzhľad (statické CSS je priamo v súbore,
 * písma a ikony z Google Fonts), motív zdieľa s appkou cez theme.js (kľúč nas-theme).
 * Nové vydanie treba zatiaľ dopísať ručne (karta <details> v príslušnej generácii).
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
?>
<!DOCTYPE html><html lang="sk"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zmeny — Správa — Evidencia receptov</title>
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/png" sizes="192x192" href="../app-icons/icon-192.png?v=5">
  <link rel="apple-touch-icon" sizes="180x180" href="../app-icons/apple-touch-icon.png?v=5">
  <meta name="description" content="Prehľad všetkých vydaní aplikácie Evidencia receptov.">
  <meta name="theme-color" content="#FCF9F4" media="(prefers-color-scheme: light)">
  <meta name="theme-color" content="#131411" media="(prefers-color-scheme: dark)">
  <script src="../theme.js"></script>
  <script>if (document.documentElement.getAttribute('data-bs-theme') === 'dark') document.documentElement.classList.add('dark');</script>
  <style>*,:after,:before{--tw-border-spacing-x:0;--tw-border-spacing-y:0;--tw-translate-x:0;--tw-translate-y:0;--tw-rotate:0;--tw-skew-x:0;--tw-skew-y:0;--tw-scale-x:1;--tw-scale-y:1;--tw-pan-x: ;--tw-pan-y: ;--tw-pinch-zoom: ;--tw-scroll-snap-strictness:proximity;--tw-gradient-from-position: ;--tw-gradient-via-position: ;--tw-gradient-to-position: ;--tw-ordinal: ;--tw-slashed-zero: ;--tw-numeric-figure: ;--tw-numeric-spacing: ;--tw-numeric-fraction: ;--tw-ring-inset: ;--tw-ring-offset-width:0px;--tw-ring-offset-color:#fff;--tw-ring-color:rgba(59,130,246,.5);--tw-ring-offset-shadow:0 0 #0000;--tw-ring-shadow:0 0 #0000;--tw-shadow:0 0 #0000;--tw-shadow-colored:0 0 #0000;--tw-blur: ;--tw-brightness: ;--tw-contrast: ;--tw-grayscale: ;--tw-hue-rotate: ;--tw-invert: ;--tw-saturate: ;--tw-sepia: ;--tw-drop-shadow: ;--tw-backdrop-blur: ;--tw-backdrop-brightness: ;--tw-backdrop-contrast: ;--tw-backdrop-grayscale: ;--tw-backdrop-hue-rotate: ;--tw-backdrop-invert: ;--tw-backdrop-opacity: ;--tw-backdrop-saturate: ;--tw-backdrop-sepia: ;--tw-contain-size: ;--tw-contain-layout: ;--tw-contain-paint: ;--tw-contain-style: }::backdrop{--tw-border-spacing-x:0;--tw-border-spacing-y:0;--tw-translate-x:0;--tw-translate-y:0;--tw-rotate:0;--tw-skew-x:0;--tw-skew-y:0;--tw-scale-x:1;--tw-scale-y:1;--tw-pan-x: ;--tw-pan-y: ;--tw-pinch-zoom: ;--tw-scroll-snap-strictness:proximity;--tw-gradient-from-position: ;--tw-gradient-via-position: ;--tw-gradient-to-position: ;--tw-ordinal: ;--tw-slashed-zero: ;--tw-numeric-figure: ;--tw-numeric-spacing: ;--tw-numeric-fraction: ;--tw-ring-inset: ;--tw-ring-offset-width:0px;--tw-ring-offset-color:#fff;--tw-ring-color:rgba(59,130,246,.5);--tw-ring-offset-shadow:0 0 #0000;--tw-ring-shadow:0 0 #0000;--tw-shadow:0 0 #0000;--tw-shadow-colored:0 0 #0000;--tw-blur: ;--tw-brightness: ;--tw-contrast: ;--tw-grayscale: ;--tw-hue-rotate: ;--tw-invert: ;--tw-saturate: ;--tw-sepia: ;--tw-drop-shadow: ;--tw-backdrop-blur: ;--tw-backdrop-brightness: ;--tw-backdrop-contrast: ;--tw-backdrop-grayscale: ;--tw-backdrop-hue-rotate: ;--tw-backdrop-invert: ;--tw-backdrop-opacity: ;--tw-backdrop-saturate: ;--tw-backdrop-sepia: ;--tw-contain-size: ;--tw-contain-layout: ;--tw-contain-paint: ;--tw-contain-style: }/*! tailwindcss v3.4.19 | MIT License | https://tailwindcss.com*/*,:after,:before{box-sizing:border-box;border:0 solid #e5e7eb}:after,:before{--tw-content:""}:host,html{line-height:1.5;-webkit-text-size-adjust:100%;-moz-tab-size:4;-o-tab-size:4;tab-size:4;font-family:ui-sans-serif,system-ui,sans-serif,Apple Color Emoji,Segoe UI Emoji,Segoe UI Symbol,Noto Color Emoji;font-feature-settings:normal;font-variation-settings:normal;-webkit-tap-highlight-color:transparent}body{margin:0;line-height:inherit}hr{height:0;color:inherit;border-top-width:1px}abbr:where([title]){-webkit-text-decoration:underline dotted;text-decoration:underline dotted}h1,h2,h3,h4,h5,h6{font-size:inherit;font-weight:inherit}a{color:inherit;text-decoration:inherit}b,strong{font-weight:bolder}code,kbd,pre,samp{font-family:Fira Code,monospace;font-feature-settings:normal;font-variation-settings:normal;font-size:1em}small{font-size:80%}sub,sup{font-size:75%;line-height:0;position:relative;vertical-align:baseline}sub{bottom:-.25em}sup{top:-.5em}table{text-indent:0;border-color:inherit;border-collapse:collapse}button,input,optgroup,select,textarea{font-family:inherit;font-feature-settings:inherit;font-variation-settings:inherit;font-size:100%;font-weight:inherit;line-height:inherit;letter-spacing:inherit;color:inherit;margin:0;padding:0}button,select{text-transform:none}button,input:where([type=button]),input:where([type=reset]),input:where([type=submit]){-webkit-appearance:button;background-color:transparent;background-image:none}:-moz-focusring{outline:auto}:-moz-ui-invalid{box-shadow:none}progress{vertical-align:baseline}::-webkit-inner-spin-button,::-webkit-outer-spin-button{height:auto}[type=search]{-webkit-appearance:textfield;outline-offset:-2px}::-webkit-search-decoration{-webkit-appearance:none}::-webkit-file-upload-button{-webkit-appearance:button;font:inherit}summary{display:list-item}blockquote,dd,dl,figure,h1,h2,h3,h4,h5,h6,hr,p,pre{margin:0}fieldset{margin:0}fieldset,legend{padding:0}menu,ol,ul{list-style:none;margin:0;padding:0}dialog{padding:0}textarea{resize:vertical}input::-moz-placeholder,textarea::-moz-placeholder{opacity:1;color:#9ca3af}input::placeholder,textarea::placeholder{opacity:1;color:#9ca3af}[role=button],button{cursor:pointer}:disabled{cursor:default}audio,canvas,embed,iframe,img,object,svg,video{display:block;vertical-align:middle}img,video{max-width:100%;height:auto}[hidden]:where(:not([hidden=until-found])){display:none}input:where(:not([type])),input:where([type=date]),input:where([type=datetime-local]),input:where([type=email]),input:where([type=month]),input:where([type=number]),input:where([type=password]),input:where([type=search]),input:where([type=tel]),input:where([type=text]),input:where([type=time]),input:where([type=url]),input:where([type=week]),select,select:where([multiple]),textarea{-webkit-appearance:none;-moz-appearance:none;appearance:none;background-color:#fff;border-color:#6b7280;border-width:1px;border-radius:0;padding:.5rem .75rem;font-size:1rem;line-height:1.5rem;--tw-shadow:0 0 #0000}input:where(:not([type])):focus,input:where([type=date]):focus,input:where([type=datetime-local]):focus,input:where([type=email]):focus,input:where([type=month]):focus,input:where([type=number]):focus,input:where([type=password]):focus,input:where([type=search]):focus,input:where([type=tel]):focus,input:where([type=text]):focus,input:where([type=time]):focus,input:where([type=url]):focus,input:where([type=week]):focus,select:focus,select:where([multiple]):focus,textarea:focus{outline:2px solid transparent;outline-offset:2px;--tw-ring-inset:var(--tw-empty,/*!*/ /*!*/);--tw-ring-offset-width:0px;--tw-ring-offset-color:#fff;--tw-ring-color:#2563eb;--tw-ring-offset-shadow:var(--tw-ring-inset) 0 0 0 var(--tw-ring-offset-width) var(--tw-ring-offset-color);--tw-ring-shadow:var(--tw-ring-inset) 0 0 0 calc(1px + var(--tw-ring-offset-width)) var(--tw-ring-color);box-shadow:var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow);border-color:#2563eb}input::-moz-placeholder,textarea::-moz-placeholder{color:#6b7280;opacity:1}input::placeholder,textarea::placeholder{color:#6b7280;opacity:1}::-webkit-datetime-edit-fields-wrapper{padding:0}::-webkit-date-and-time-value{min-height:1.5em;text-align:inherit}::-webkit-datetime-edit{display:inline-flex}::-webkit-datetime-edit,::-webkit-datetime-edit-day-field,::-webkit-datetime-edit-hour-field,::-webkit-datetime-edit-meridiem-field,::-webkit-datetime-edit-millisecond-field,::-webkit-datetime-edit-minute-field,::-webkit-datetime-edit-month-field,::-webkit-datetime-edit-second-field,::-webkit-datetime-edit-year-field{padding-top:0;padding-bottom:0}select{background-image:url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3E%3C/svg%3E");background-position:right .5rem center;background-repeat:no-repeat;background-size:1.5em 1.5em;padding-right:2.5rem;-webkit-print-color-adjust:exact;print-color-adjust:exact}select:where([multiple]),select:where([size]:not([size="1"])){background-image:none;background-position:0 0;background-repeat:unset;background-size:initial;padding-right:.75rem;-webkit-print-color-adjust:unset;print-color-adjust:unset}input:where([type=checkbox]),input:where([type=radio]){-webkit-appearance:none;-moz-appearance:none;appearance:none;padding:0;-webkit-print-color-adjust:exact;print-color-adjust:exact;display:inline-block;vertical-align:middle;background-origin:border-box;-webkit-user-select:none;-moz-user-select:none;user-select:none;flex-shrink:0;height:1rem;width:1rem;color:#2563eb;background-color:#fff;border-color:#6b7280;border-width:1px;--tw-shadow:0 0 #0000}input:where([type=checkbox]){border-radius:0}input:where([type=radio]){border-radius:100%}input:where([type=checkbox]):focus,input:where([type=radio]):focus{outline:2px solid transparent;outline-offset:2px;--tw-ring-inset:var(--tw-empty,/*!*/ /*!*/);--tw-ring-offset-width:2px;--tw-ring-offset-color:#fff;--tw-ring-color:#2563eb;--tw-ring-offset-shadow:var(--tw-ring-inset) 0 0 0 var(--tw-ring-offset-width) var(--tw-ring-offset-color);--tw-ring-shadow:var(--tw-ring-inset) 0 0 0 calc(2px + var(--tw-ring-offset-width)) var(--tw-ring-color);box-shadow:var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}input:where([type=checkbox]):checked,input:where([type=radio]):checked{border-color:transparent;background-color:currentColor;background-size:100% 100%;background-position:50%;background-repeat:no-repeat}input:where([type=checkbox]):checked{background-image:url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%23fff' viewBox='0 0 16 16'%3E%3Cpath d='M12.207 4.793a1 1 0 0 1 0 1.414l-5 5a1 1 0 0 1-1.414 0l-2-2a1 1 0 0 1 1.414-1.414L6.5 9.086l4.293-4.293a1 1 0 0 1 1.414 0'/%3E%3C/svg%3E")}@media (forced-colors:active) {input:where([type=checkbox]):checked{-webkit-appearance:auto;-moz-appearance:auto;appearance:auto}}input:where([type=radio]):checked{background-image:url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%23fff' viewBox='0 0 16 16'%3E%3Ccircle cx='8' cy='8' r='3'/%3E%3C/svg%3E")}@media (forced-colors:active) {input:where([type=radio]):checked{-webkit-appearance:auto;-moz-appearance:auto;appearance:auto}}input:where([type=checkbox]):checked:focus,input:where([type=checkbox]):checked:hover,input:where([type=radio]):checked:focus,input:where([type=radio]):checked:hover{border-color:transparent;background-color:currentColor}input:where([type=checkbox]):indeterminate{background-image:url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 16 16'%3E%3Cpath stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M4 8h8'/%3E%3C/svg%3E");border-color:transparent;background-color:currentColor;background-size:100% 100%;background-position:50%;background-repeat:no-repeat}@media (forced-colors:active) {input:where([type=checkbox]):indeterminate{-webkit-appearance:auto;-moz-appearance:auto;appearance:auto}}input:where([type=checkbox]):indeterminate:focus,input:where([type=checkbox]):indeterminate:hover{border-color:transparent;background-color:currentColor}input:where([type=file]){background:unset;border-color:inherit;border-width:0;border-radius:0;padding:0;font-size:unset;line-height:inherit}input:where([type=file]):focus{outline:1px solid ButtonText;outline:1px auto -webkit-focus-ring-color}html{-webkit-text-size-adjust:100%}summary::-webkit-details-marker{display:none}.pointer-events-none{pointer-events:none}.absolute{position:absolute}.relative{position:relative}.sticky{position:sticky}.left-3{left:.75rem}.top-0{top:0}.top-1\/2{top:50%}.z-20{z-index:20}.col-span-full{grid-column:1/-1}.-mx-gutter-md{margin-left:-16px;margin-right:-16px}.mx-auto{margin-left:auto;margin-right:auto}.mt-0\.5{margin-top:.125rem}.mt-gutter-md{margin-top:16px}.mt-gutter-sm{margin-top:8px}.block{display:block}.inline{display:inline}.flex{display:flex}.inline-flex{display:inline-flex}.grid{display:grid}.hidden{display:none}.h-10{height:2.5rem}.h-full{height:100%}.min-h-screen{min-height:100vh}.w-10{width:2.5rem}.w-full{width:100%}.min-w-0{min-width:0}.max-w-6xl{max-width:72rem}.max-w-full{max-width:100%}.max-w-prose{max-width:65ch}.flex-1{flex:1 1 0%}.shrink-0{flex-shrink:0}.-translate-y-1\/2{--tw-translate-y:-50%;transform:translate(var(--tw-translate-x),var(--tw-translate-y)) rotate(var(--tw-rotate)) skewX(var(--tw-skew-x)) skewY(var(--tw-skew-y)) scaleX(var(--tw-scale-x)) scaleY(var(--tw-scale-y))}.cursor-pointer{cursor:pointer}.list-disc{list-style-type:disc}.list-none{list-style-type:none}.grid-cols-1{grid-template-columns:repeat(1,minmax(0,1fr))}.grid-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}.flex-col{flex-direction:column}.flex-wrap{flex-wrap:wrap}.items-start{align-items:flex-start}.items-center{align-items:center}.items-stretch{align-items:stretch}.justify-center{justify-content:center}.justify-between{justify-content:space-between}.gap-gutter-lg{gap:24px}.gap-gutter-md{gap:16px}.gap-gutter-sm{gap:8px}.gap-gutter-xl{gap:32px}.gap-gutter-xs{gap:4px}.overflow-x-auto{overflow-x:auto}.truncate{overflow:hidden;text-overflow:ellipsis}.truncate,.whitespace-nowrap{white-space:nowrap}.text-balance{text-wrap:balance}.text-pretty{text-wrap:pretty}.rounded-full{border-radius:9999px}.rounded-md{border-radius:12px}.rounded-sm{border-radius:6px}.rounded-xl{border-radius:20px}.border{border-width:1px}.border-b{border-bottom-width:1px}.border-t{border-top-width:1px}.border-light-outline-variant{--tw-border-opacity:1;border-color:rgb(224 190 193/var(--tw-border-opacity,1))}.border-light-primary{--tw-border-opacity:1;border-color:rgb(120 0 38/var(--tw-border-opacity,1))}.bg-light-primary{--tw-bg-opacity:1;background-color:rgb(120 0 38/var(--tw-bg-opacity,1))}.bg-light-secondary{--tw-bg-opacity:1;background-color:rgb(128 86 0/var(--tw-bg-opacity,1))}.bg-light-surface{--tw-bg-opacity:1;background-color:rgb(252 249 244/var(--tw-bg-opacity,1))}.bg-light-surface-container-high{--tw-bg-opacity:1;background-color:rgb(235 232 227/var(--tw-bg-opacity,1))}.bg-light-surface-container-low{--tw-bg-opacity:1;background-color:rgb(246 243 238/var(--tw-bg-opacity,1))}.bg-light-surface-container-lowest{--tw-bg-opacity:1;background-color:rgb(255 255 255/var(--tw-bg-opacity,1))}.bg-light-surface-variant{--tw-bg-opacity:1;background-color:rgb(253 218 220/var(--tw-bg-opacity,1))}.bg-light-surface\/95{background-color:hsla(38,57%,97%,.95)}.bg-light-tertiary{--tw-bg-opacity:1;background-color:rgb(0 66 49/var(--tw-bg-opacity,1))}.p-gutter-md{padding:16px}.p-gutter-sm{padding:8px}.p-gutter-xs{padding:4px}.px-3{padding-left:.75rem;padding-right:.75rem}.px-gutter-md{padding-left:16px;padding-right:16px}.px-gutter-sm{padding-left:8px;padding-right:8px}.px-gutter-xs{padding-left:4px;padding-right:4px}.py-gutter-lg{padding-top:24px;padding-bottom:24px}.py-gutter-sm{padding-top:8px;padding-bottom:8px}.py-gutter-xl{padding-top:32px;padding-bottom:32px}.py-gutter-xs{padding-top:4px;padding-bottom:4px}.pb-gutter-sm{padding-bottom:8px}.pl-9{padding-left:2.25rem}.pl-gutter-md{padding-left:16px}.pr-gutter-md{padding-right:16px}.pt-gutter-md{padding-top:16px}.pt-gutter-sm{padding-top:8px}.pt-gutter-xs{padding-top:4px}.text-center{text-align:center}.font-body{font-family:Work Sans,sans-serif}.font-display,.font-headline{font-family:Bitter,sans-serif}.font-label{font-family:Work Sans,sans-serif}.font-mono{font-family:Fira Code,monospace}.font-title{font-family:Bitter,sans-serif}.text-body-lg{font-size:16px;line-height:24px}.text-body-lg,.text-body-md{letter-spacing:0;font-weight:400}.text-body-md{font-size:14px;line-height:21px}.text-body-sm{font-size:12px;line-height:18px;letter-spacing:.1px;font-weight:400}.text-display-lg-mobile{font-size:28px;line-height:34px;letter-spacing:-.25px;font-weight:700}.text-headline-md{font-size:22px;line-height:28px;letter-spacing:-.15px;font-weight:600}.text-label-lg{font-size:14px;line-height:20px;letter-spacing:.1px;font-weight:600}.text-label-sm{letter-spacing:.2px;font-weight:600}.text-label-sm,.text-mono-sm{font-size:12px;line-height:16px}.text-mono-sm{letter-spacing:0;font-weight:500}.text-title-lg{font-size:18px;line-height:24px}.text-title-lg,.text-title-md{letter-spacing:0;font-weight:600}.text-title-md{font-size:16px;line-height:22px}.font-semibold{font-weight:600}.tabular-nums{--tw-numeric-spacing:tabular-nums;font-variant-numeric:var(--tw-ordinal) var(--tw-slashed-zero) var(--tw-numeric-figure) var(--tw-numeric-spacing) var(--tw-numeric-fraction)}.text-dark-on-surface{--tw-text-opacity:1;color:rgb(229 226 221/var(--tw-text-opacity,1))}.text-light-on-primary,.text-light-on-secondary{--tw-text-opacity:1;color:rgb(255 255 255/var(--tw-text-opacity,1))}.text-light-on-surface{--tw-text-opacity:1;color:rgb(28 28 25/var(--tw-text-opacity,1))}.text-light-on-surface-variant{--tw-text-opacity:1;color:rgb(89 65 67/var(--tw-text-opacity,1))}.text-light-on-tertiary{--tw-text-opacity:1;color:rgb(255 255 255/var(--tw-text-opacity,1))}.text-light-primary{--tw-text-opacity:1;color:rgb(120 0 38/var(--tw-text-opacity,1))}.text-light-secondary{--tw-text-opacity:1;color:rgb(128 86 0/var(--tw-text-opacity,1))}.backdrop-blur{--tw-backdrop-blur:blur(8px);-webkit-backdrop-filter:var(--tw-backdrop-blur) var(--tw-backdrop-brightness) var(--tw-backdrop-contrast) var(--tw-backdrop-grayscale) var(--tw-backdrop-hue-rotate) var(--tw-backdrop-invert) var(--tw-backdrop-opacity) var(--tw-backdrop-saturate) var(--tw-backdrop-sepia);backdrop-filter:var(--tw-backdrop-blur) var(--tw-backdrop-brightness) var(--tw-backdrop-contrast) var(--tw-backdrop-grayscale) var(--tw-backdrop-hue-rotate) var(--tw-backdrop-invert) var(--tw-backdrop-opacity) var(--tw-backdrop-saturate) var(--tw-backdrop-sepia)}.transition-colors{transition-property:color,background-color,border-color,text-decoration-color,fill,stroke;transition-timing-function:cubic-bezier(.4,0,.2,1);transition-duration:.15s}.transition-transform{transition-property:transform;transition-timing-function:cubic-bezier(.4,0,.2,1)}.duration-state-change,.transition-transform{transition-duration:.15s}.ease-out{transition-timing-function:cubic-bezier(0,0,.2,1)}.ease-state-change{transition-timing-function:ease-out}.no-scrollbar{scrollbar-width:none}.no-scrollbar::-webkit-scrollbar{display:none}.placeholder\:text-light-outline::-moz-placeholder{--tw-text-opacity:1;color:rgb(140 112 114/var(--tw-text-opacity,1))}.placeholder\:text-light-outline::placeholder{--tw-text-opacity:1;color:rgb(140 112 114/var(--tw-text-opacity,1))}.hover\:bg-light-primary-container:hover{--tw-bg-opacity:1;background-color:rgb(159 18 57/var(--tw-bg-opacity,1))}.hover\:bg-light-surface-container-low:hover{--tw-bg-opacity:1;background-color:rgb(246 243 238/var(--tw-bg-opacity,1))}.hover\:bg-light-surface-container-lowest:hover{--tw-bg-opacity:1;background-color:rgb(255 255 255/var(--tw-bg-opacity,1))}.hover\:underline:hover{text-decoration-line:underline}.focus\:border-light-primary:focus{--tw-border-opacity:1;border-color:rgb(120 0 38/var(--tw-border-opacity,1))}.focus\:ring-0:focus{--tw-ring-offset-shadow:var(--tw-ring-inset) 0 0 0 var(--tw-ring-offset-width) var(--tw-ring-offset-color);--tw-ring-shadow:var(--tw-ring-inset) 0 0 0 calc(var(--tw-ring-offset-width)) var(--tw-ring-color);box-shadow:var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow,0 0 #0000)}.group[open] .group-open\:rotate-180{--tw-rotate:180deg;transform:translate(var(--tw-translate-x),var(--tw-translate-y)) rotate(var(--tw-rotate)) skewX(var(--tw-skew-x)) skewY(var(--tw-skew-y)) scaleX(var(--tw-scale-x)) scaleY(var(--tw-scale-y))}.dark\:border-dark-outline-variant:is(.dark *){--tw-border-opacity:1;border-color:rgb(89 65 67/var(--tw-border-opacity,1))}.dark\:border-dark-primary:is(.dark *){--tw-border-opacity:1;border-color:rgb(255 178 186/var(--tw-border-opacity,1))}.dark\:bg-dark-primary:is(.dark *){--tw-bg-opacity:1;background-color:rgb(255 178 186/var(--tw-bg-opacity,1))}.dark\:bg-dark-secondary:is(.dark *){--tw-bg-opacity:1;background-color:rgb(255 186 70/var(--tw-bg-opacity,1))}.dark\:bg-dark-surface:is(.dark *){--tw-bg-opacity:1;background-color:rgb(19 20 17/var(--tw-bg-opacity,1))}.dark\:bg-dark-surface-container:is(.dark *){--tw-bg-opacity:1;background-color:rgb(32 32 29/var(--tw-bg-opacity,1))}.dark\:bg-dark-surface-container-high:is(.dark *){--tw-bg-opacity:1;background-color:rgb(42 42 39/var(--tw-bg-opacity,1))}.dark\:bg-dark-surface-container-low:is(.dark *){--tw-bg-opacity:1;background-color:rgb(28 28 25/var(--tw-bg-opacity,1))}.dark\:bg-dark-surface-container-lowest:is(.dark *){--tw-bg-opacity:1;background-color:rgb(14 14 12/var(--tw-bg-opacity,1))}.dark\:bg-dark-surface-variant:is(.dark *){--tw-bg-opacity:1;background-color:rgb(89 65 67/var(--tw-bg-opacity,1))}.dark\:bg-dark-surface\/95:is(.dark *){background-color:rgba(19,20,17,.95)}.dark\:bg-dark-tertiary:is(.dark *){--tw-bg-opacity:1;background-color:rgb(139 213 184/var(--tw-bg-opacity,1))}.dark\:text-dark-on-primary:is(.dark *){--tw-text-opacity:1;color:rgb(103 0 32/var(--tw-text-opacity,1))}.dark\:text-dark-on-secondary:is(.dark *){--tw-text-opacity:1;color:rgb(68 44 0/var(--tw-text-opacity,1))}.dark\:text-dark-on-surface:is(.dark *){--tw-text-opacity:1;color:rgb(229 226 221/var(--tw-text-opacity,1))}.dark\:text-dark-on-surface-variant:is(.dark *){--tw-text-opacity:1;color:rgb(224 190 193/var(--tw-text-opacity,1))}.dark\:text-dark-on-tertiary:is(.dark *){--tw-text-opacity:1;color:rgb(0 56 41/var(--tw-text-opacity,1))}.dark\:text-dark-primary:is(.dark *){--tw-text-opacity:1;color:rgb(255 178 186/var(--tw-text-opacity,1))}.dark\:text-dark-secondary:is(.dark *){--tw-text-opacity:1;color:rgb(255 186 70/var(--tw-text-opacity,1))}.dark\:placeholder\:text-dark-outline:is(.dark *)::-moz-placeholder{--tw-text-opacity:1;color:rgb(168 137 140/var(--tw-text-opacity,1))}.dark\:placeholder\:text-dark-outline:is(.dark *)::placeholder{--tw-text-opacity:1;color:rgb(168 137 140/var(--tw-text-opacity,1))}.dark\:hover\:bg-dark-primary-container:hover:is(.dark *){--tw-bg-opacity:1;background-color:rgb(159 18 57/var(--tw-bg-opacity,1))}.dark\:hover\:bg-dark-surface-container-low:hover:is(.dark *){--tw-bg-opacity:1;background-color:rgb(28 28 25/var(--tw-bg-opacity,1))}.dark\:hover\:bg-dark-surface-container-lowest:hover:is(.dark *){--tw-bg-opacity:1;background-color:rgb(14 14 12/var(--tw-bg-opacity,1))}.dark\:hover\:text-dark-on-primary-container:hover:is(.dark *){--tw-text-opacity:1;color:rgb(255 173 182/var(--tw-text-opacity,1))}.dark\:focus\:border-dark-primary:focus:is(.dark *){--tw-border-opacity:1;border-color:rgb(255 178 186/var(--tw-border-opacity,1))}@media (min-width:640px){.sm\:inline{display:inline}.sm\:inline-flex{display:inline-flex}.sm\:w-auto{width:auto}.sm\:p-gutter-md{padding:16px}.sm\:px-gutter-md{padding-left:16px}.sm\:pr-gutter-md,.sm\:px-gutter-md{padding-right:16px}.sm\:text-headline-md{font-size:22px;line-height:28px;letter-spacing:-.15px;font-weight:600}}@media (min-width:768px){.md\:mx-0{margin-left:0;margin-right:0}.md\:grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}.md\:gap-gutter-md{gap:16px}.md\:p-gutter-lg{padding:24px}.md\:px-0{padding-left:0;padding-right:0}.md\:px-page-margin{padding-left:24px;padding-right:24px}.md\:py-gutter-xl{padding-top:32px;padding-bottom:32px}.md\:text-display-lg{font-size:42px;line-height:48px;letter-spacing:-.5px;font-weight:700}.md\:text-headline-lg{font-size:28px;line-height:34px;letter-spacing:-.25px;font-weight:700}}@media (min-width:1024px){.lg\:w-72{width:18rem}.lg\:grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}.lg\:flex-row{flex-direction:row}.lg\:items-center{align-items:center}.lg\:justify-between{justify-content:space-between}.lg\:gap-gutter-md{gap:16px}}</style>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'light-primary': '#780026',
        'light-on-primary': '#FFFFFF',
        'light-primary-container': '#9F1239',
        'light-on-primary-container': '#FFADB6',
        'light-secondary': '#805600',
        'light-on-secondary': '#FFFFFF',
        'light-secondary-container': '#FEB63C',
        'light-on-secondary-container': '#6E4900',
        'light-tertiary': '#004231',
        'light-on-tertiary': '#FFFFFF',
        'light-tertiary-container': '#005C45',
        'light-on-tertiary-container': '#88D2B5',
        'light-error': '#BA1A1A',
        'light-on-error': '#FFFFFF',
        'light-error-container': '#FFDAD6',
        'light-on-error-container': '#93000A',
        'light-background': '#FCF9F4',
        'light-on-background': '#1C1C19',
        'light-surface': '#FCF9F4',
        'light-surface-dim': '#DCDAD5',
        'light-surface-bright': '#FCF9F4',
        'light-surface-container-lowest': '#FFFFFF',
        'light-surface-container-low': '#F6F3EE',
        'light-surface-container': '#F0EDE9',
        'light-surface-container-high': '#EBE8E3',
        'light-surface-container-highest': '#E5E2DD',
        'light-on-surface': '#1C1C19',
        'light-surface-variant': '#FDDADC',
        'light-on-surface-variant': '#594143',
        'light-outline': '#8C7072',
        'light-outline-variant': '#E0BEC1',
        'light-inverse-surface': '#31302D',
        'light-inverse-on-surface': '#F3F0EB',
        'light-inverse-primary': '#FFB2BA',
        'dark-primary': '#FFB2BA',
        'dark-on-primary': '#670020',
        'dark-primary-container': '#9F1239',
        'dark-on-primary-container': '#FFADB6',
        'dark-secondary': '#FFBA46',
        'dark-on-secondary': '#442C00',
        'dark-secondary-container': '#C68700',
        'dark-on-secondary-container': '#3E2800',
        'dark-tertiary': '#8BD5B8',
        'dark-on-tertiary': '#003829',
        'dark-tertiary-container': '#005C45',
        'dark-on-tertiary-container': '#88D2B5',
        'dark-error': '#FFB4AB',
        'dark-on-error': '#690005',
        'dark-error-container': '#93000A',
        'dark-on-error-container': '#FFDAD6',
        'dark-background': '#131411',
        'dark-on-background': '#E5E2DD',
        'dark-surface': '#131411',
        'dark-surface-dim': '#131411',
        'dark-surface-bright': '#3A3936',
        'dark-surface-container-lowest': '#0E0E0C',
        'dark-surface-container-low': '#1C1C19',
        'dark-surface-container': '#20201D',
        'dark-surface-container-high': '#2A2A27',
        'dark-surface-container-highest': '#353532',
        'dark-on-surface': '#E5E2DD',
        'dark-surface-variant': '#594143',
        'dark-on-surface-variant': '#E0BEC1',
        'dark-outline': '#A8898C',
        'dark-outline-variant': '#594143',
        'dark-inverse-surface': '#E5E2DD',
        'dark-inverse-on-surface': '#31302D',
        'dark-inverse-primary': '#B32446',
      },
      borderRadius: {
        'sm': '6px',
        'DEFAULT': '12px',
        'md': '12px',
        'lg': '16px',
        'xl': '20px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '40px',
        'page-margin': '24px',
      },
      fontFamily: {
        'display': ['"Bitter"', 'sans-serif'],
        'headline': ['"Bitter"', 'sans-serif'],
        'title': ['"Bitter"', 'sans-serif'],
        'body': ['"Work Sans"', 'sans-serif'],
        'label': ['"Work Sans"', 'sans-serif'],
        'mono': ['"Fira Code"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['42px', { lineHeight: '48px', letterSpacing: '-0.5px', fontWeight: '700' }],
        'display-lg-mobile': ['28px', { lineHeight: '34px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-lg': ['28px', { lineHeight: '34px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-md': ['22px', { lineHeight: '28px', letterSpacing: '-0.15px', fontWeight: '600' }],
        'title-lg': ['18px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
        'title-md': ['16px', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '600' }],
        'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['14px', { lineHeight: '21px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '18px', letterSpacing: '0.1px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0.1px', fontWeight: '600' }],
        'label-sm': ['12px', { lineHeight: '16px', letterSpacing: '0.2px', fontWeight: '600' }],
        'mono-md': ['13px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '500' }],
        'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': '150ms',
        'surface-enter': '220ms',
      },
      transitionDelay: {
        'state-change': '0ms',
        'surface-enter': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
        'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bitter:wght@600;700&amp;family=Fira+Code:wght@500&amp;family=Work+Sans:wght@400;500;600&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&amp;icon_names=arrow_back,check_circle,dark_mode,database,expand_more,light_mode,menu_book,open_in_new,search,terminal&amp;display=block" rel="stylesheet">
  <style>.material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }</style>
</head>
<body class="bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface font-body min-h-screen">
  <div class="w-full max-w-6xl mx-auto px-gutter-md py-gutter-lg md:px-page-margin md:py-gutter-xl flex flex-col gap-gutter-lg">
    <header class="flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-sm md:gap-gutter-md">
        <div class="flex items-center gap-gutter-sm min-w-0">
          <img src="../app-icons/icon-192.png?v=5" alt="" class="w-10 h-10 rounded-md shrink-0">
          <div class="flex flex-col min-w-0">
            <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">Evidencia Receptov</span>
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate">JustMajkiFTW/Evidencia-Receptov</span>
          </div>
        </div>

        <div class="flex items-center gap-gutter-sm shrink-0">
          <a href="index.php" aria-label="Späť do Správy" class="inline-flex items-center justify-center gap-gutter-xs h-10 px-gutter-sm sm:pr-gutter-md rounded-full bg-light-surface-container-lowest dark:bg-dark-surface-container-lowest text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>
            <span class="font-label text-label-lg hidden sm:inline">Správa</span>
          </a>
          <button id="theme-toggle" type="button" aria-label="Prepnúť tmavý režim" class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-light-surface-container-lowest dark:bg-dark-surface-container-lowest text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change ease-state-change">
            <span id="theme-icon" class="material-symbols-outlined text-title-lg" aria-hidden="true">dark_mode</span>
          </button>
          <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases" target="_blank" rel="noopener noreferrer" aria-label="GitHub vydania" class="inline-flex items-center justify-center gap-gutter-sm h-10 px-gutter-sm sm:px-gutter-md rounded-md bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary hover:bg-light-primary-container dark:hover:bg-dark-primary-container dark:hover:text-dark-on-primary-container transition-colors duration-state-change ease-state-change">
          <span class="material-symbols-outlined text-title-lg" aria-hidden="true">open_in_new</span>
          <span class="font-label text-label-lg hidden sm:inline">GitHub</span>
          </a>
        </div>
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <h1 class="font-display text-display-lg-mobile md:text-display-lg text-light-on-surface dark:text-dark-on-surface text-balance">Prehľad všetkých vydaní</h1>
        <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant max-w-prose text-pretty">
          Všetkých 37 verzií od v1.0.0 po V3.7.0 prehľadne podľa generácií. Ťuknutím na staršie vydanie rozbalíš detaily aj SQL poznámky.
        </p>
      </div>

      <div class="grid grid-cols-3 gap-gutter-sm md:gap-gutter-md items-stretch">
        <div class="bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-sm sm:p-gutter-md flex flex-col gap-gutter-xs h-full min-w-0">
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Vydania</span>
          <span class="font-headline text-title-lg sm:text-headline-md md:text-headline-lg text-light-primary dark:text-dark-primary tabular-nums">37</span>
        </div>
        <div class="bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-sm sm:p-gutter-md flex flex-col gap-gutter-xs h-full min-w-0">
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Aktuálna</span>
          <span class="font-headline text-title-lg sm:text-headline-md md:text-headline-lg text-light-on-surface dark:text-dark-on-surface tabular-nums">V3.7.0</span>
        </div>
        <div class="bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-sm sm:p-gutter-md flex flex-col gap-gutter-xs h-full min-w-0">
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Migrácie</span>
          <span class="font-headline text-title-lg sm:text-headline-md md:text-headline-lg text-light-secondary dark:text-dark-secondary tabular-nums">13</span>
        </div>
      </div>
    </header>

    <nav aria-label="Filtrovanie vydaní" class="sticky top-0 z-20 -mx-gutter-md px-gutter-md md:mx-0 md:px-0 bg-light-surface/95 dark:bg-dark-surface/95 backdrop-blur py-gutter-sm border-b border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-sm">
      <div class="flex flex-col gap-gutter-sm lg:flex-row lg:items-center lg:justify-between lg:gap-gutter-md">
        <div class="min-w-0">
          <div role="tablist" aria-label="Hlavné verzie" class="no-scrollbar flex w-full sm:inline-flex sm:w-auto max-w-full overflow-x-auto items-center gap-gutter-xs p-gutter-xs rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high border border-light-outline-variant dark:border-dark-outline-variant">
            <button type="button" role="tab" data-tab="v3" aria-selected="true" class="tab-btn shrink-0 px-3 sm:px-gutter-md py-gutter-sm rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary transition-colors duration-state-change">
              <span class="font-label text-label-lg whitespace-nowrap">v3.x (7)</span>
            </button>
            <button type="button" role="tab" data-tab="v2" aria-selected="false" class="tab-btn shrink-0 px-3 sm:px-gutter-md py-gutter-sm rounded-full text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-lowest dark:hover:bg-dark-surface-container-lowest transition-colors duration-state-change">
              <span class="font-label text-label-lg whitespace-nowrap">v2.x (20)</span>
            </button>
            <button type="button" role="tab" data-tab="v1" aria-selected="false" class="tab-btn shrink-0 px-3 sm:px-gutter-md py-gutter-sm rounded-full text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-lowest dark:hover:bg-dark-surface-container-lowest transition-colors duration-state-change">
              <span class="font-label text-label-lg whitespace-nowrap">v1.x (10)</span>
            </button>
            <button type="button" role="tab" data-tab="all" aria-selected="false" class="tab-btn shrink-0 px-3 sm:px-gutter-md py-gutter-sm rounded-full text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-lowest dark:hover:bg-dark-surface-container-lowest transition-colors duration-state-change">
              <span class="font-label text-label-lg whitespace-nowrap">Všetky (37)</span>
            </button>
          </div>
        </div>

        <div class="flex items-center gap-gutter-sm">
          <div class="relative flex-1 min-w-0 lg:w-72">
            <span class="material-symbols-outlined text-title-md text-light-on-surface-variant dark:text-dark-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input id="release-search" autocomplete="off" type="search" placeholder="Hľadať funkciu alebo SQL..." aria-label="Hľadať vo vydaniach" class="w-full pl-9 pr-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-outline dark:placeholder:text-dark-outline focus:border-light-primary dark:focus:border-dark-primary focus:ring-0">
          </div>

          <button id="migration-filter" type="button" aria-pressed="false" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest dark:bg-dark-surface-container-low text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change">
            <span class="material-symbols-outlined text-title-md text-light-secondary dark:text-dark-secondary" aria-hidden="true">database</span>
            <span class="font-label text-label-lg whitespace-nowrap">Len migrácie</span>
          </button>
        </div>
      </div>
    </nav>

    <main class="flex flex-col gap-gutter-xl">
      
        <section id="group-v3" data-group="v3" class="major-group flex flex-col gap-gutter-md">
          <div class="flex flex-wrap items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
            <div class="flex flex-col gap-gutter-xs">
              <h2 class="font-headline text-headline-md md:text-headline-lg text-light-on-surface dark:text-dark-on-surface">Generácia 3.x</h2>
              <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">AI asistentka Varečka, letáky, výživové hodnoty a nový dizajn</p>
            </div>
            <span class="font-mono text-mono-sm text-light-primary dark:text-dark-primary tabular-nums">7 vydaní</span>
          </div>
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-sm md:gap-gutter-md items-start">
            
      <article data-major="v3" data-migration="true" data-search="v3.7.0 nový vzhľad, varečka a sprievodca appkou **nový vzhľad „kuchynská tabuľa“:** svetlé ovsené pozadie, biele karty a paprikové tlačidlá, tmavý motív v tmavom orechu. čitateľnejšie písmo (atkinson hyperlegible), väčšie zaoblenia a výrazné okraje. nová ikona appky (doska, kuchárka, varecha a bylinka). **telefón:** horná lišta (logo, meno, motív, pridať) a spodná lišta **recepty · nákup · ai · viac**, rovnaká aj v správe. letáky a objednané jedlo sú na úvode ako dlaždice a v ponuke viac. **tip na obed:** pri každom otvorení appky je iný tip. importuj `sql/migracia-3.7.sql` (stĺpec `users.prehliadka_at`). bez nej appka beží, len sa sprievodca sám neukáže. odporúčané: do `includes/.env` doplň `hlas_google_api_key` (cloud text-to-speech api, kľúč obmedzený len na toto api). bez neho ostáva gemini tts." class="release-card col-span-full w-full border border-light-primary dark:border-dark-primary bg-light-surface-container-lowest dark:bg-dark-surface-container-low rounded-xl p-gutter-md md:p-gutter-lg flex flex-col gap-gutter-md">
        <header class="flex flex-wrap items-center justify-between gap-gutter-sm">
          <div class="flex flex-wrap items-center gap-gutter-sm">
            <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
              <span class="font-mono text-mono-sm">V3.7.0</span>
            </span>
            <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-surface-variant dark:bg-dark-surface-variant text-light-on-surface-variant dark:text-dark-on-surface-variant">
              <span class="font-label text-label-sm">Najnovšie</span>
            </span>
          </div>
          <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">3. 12. 2026</time>
        </header>

        <h3 class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface text-balance">Nový vzhľad, Varečka a sprievodca appkou</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-sm md:gap-gutter-md">
          <div class="bg-light-surface-container-low dark:bg-dark-surface-container rounded-md p-gutter-md flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Nový vzhľad „Kuchynská tabuľa“:</strong> Svetlé ovsené pozadie, biele karty a paprikové tlačidlá, tmavý motív v tmavom orechu.</span></div>
<div class="bg-light-surface-container-low dark:bg-dark-surface-container rounded-md p-gutter-md flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Čitateľnejšie písmo (Atkinson Hyperlegible), väčšie zaoblenia a výrazné okraje.</span></div>
<div class="bg-light-surface-container-low dark:bg-dark-surface-container rounded-md p-gutter-md flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Nová ikona appky (doska, kuchárka, varecha a bylinka).</span></div>
<div class="bg-light-surface-container-low dark:bg-dark-surface-container rounded-md p-gutter-md flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Telefón:</strong> horná lišta (logo, meno, motív, Pridať) a spodná lišta <strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Recepty · Nákup · AI · Viac</strong>, rovnaká aj v Správe.</span></div>
<div class="bg-light-surface-container-low dark:bg-dark-surface-container rounded-md p-gutter-md flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Letáky a Objednané jedlo sú na úvode ako dlaždice a v ponuke Viac.</span></div>
<div class="bg-light-surface-container-low dark:bg-dark-surface-container rounded-md p-gutter-md flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Tip na obed:</strong> Pri každom otvorení appky je iný tip.</span></div>
        </div>

        <details class="group rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-md">
          <summary class="flex items-center justify-between gap-gutter-sm cursor-pointer list-none">
            <span class="flex items-center gap-gutter-sm">
              <span class="material-symbols-outlined text-title-md text-light-secondary dark:text-dark-secondary" aria-hidden="true">terminal</span>
              <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">Technické poznámky</span>
            </span>
            <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
          </summary>
          <ul class="pt-gutter-sm mt-gutter-sm border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-xs list-disc pl-gutter-md">
            <li class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Importuj <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">sql/migracia-3.7.sql</code> (stĺpec <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">users.prehliadka_at</code>). Bez nej appka beží, len sa sprievodca sám neukáže.</li>
<li class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Odporúčané: do <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">includes/.env</code> doplň <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">HLAS_GOOGLE_API_KEY</code> (Cloud Text-to-Speech API, kľúč obmedzený len na toto API). Bez neho ostáva Gemini TTS.</li>
          </ul>
        </details>

        <footer class="pt-gutter-sm border-t border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-between gap-gutter-sm">
          <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
          <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V3.7.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
            <span class="font-label text-label-sm">GitHub release</span>
            <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
          </a>
        </footer>
      </article>

      <details data-major="v3" data-migration="false" data-search="v3.6.1 oprava ai asistenta pri akciách a tipoch **ai asistent:** **tipy a akcie sa ukážu na obrazovke.** na „čo uvariť z akcií“ alebo „aký je tip týždňa“ asistent povedal „tipy máš na obrazovke“, ale nič sa nezobrazilo. teraz vypíše recepty, strany z kuchárok a tip týždňa so surovinami a cenami. keď to ai aj tak vynechá, appka ukáže, čo našla sama. **otázky bez upresnenia už nepadajú.** napr. „čo uvariť z akcií“ alebo „čo mám v nákupe“ skončili hláškou „asistent teraz neodpovedá“ (gemini vrátil chybu 400). opravené aj pre claude. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V3.6.1</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">29. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">oprava AI asistenta pri akciách a tipoch</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">AI asistent:</strong> <strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Tipy a akcie sa ukážu na obrazovke.</strong> Na „čo uvariť z akcií“ alebo „aký je tip týždňa“ asistent povedal „tipy máš na obrazovke“, ale nič sa nezobrazilo. Teraz vypíše recepty, strany z kuchárok a tip týždňa so surovinami a cenami. Keď to AI aj tak vynechá, appka ukáže, čo našla sama.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Otázky bez upresnenia už nepadajú.</strong> Napr. „čo uvariť z akcií“ alebo „čo mám v nákupe“ skončili hláškou „Asistent teraz neodpovedá“ (Gemini vrátil chybu 400). Opravené aj pre Claude.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V3.6.1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v3" data-migration="true" data-search="v3.6.0 letáky, ai hlas a úprava receptov cez asistenta **letáky (kaufland, tesco, lidl, billa):** nová stránka **letáky** (na pc v bočnej ponuke, na telefóne viac → letáky). ťuknutie na obchod otvorí aktuálny leták v pdf v samostatnom okne. keď vyjde nový leták, príde upozornenie. ai prečíta z letákov potraviny v akcii: naimportuj `sql/migracia-3.6.sql` cez phpmyadmin. bez nej appka beží, len bez letákov." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V3.6.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">29. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Letáky, AI hlas a úprava receptov cez asistenta</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Letáky (Kaufland, Tesco, Lidl, Billa):</strong> Nová stránka <strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Letáky</strong> (na PC v bočnej ponuke, na telefóne Viac → Letáky).</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Ťuknutie na obchod otvorí aktuálny leták v PDF v samostatnom okne.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Keď vyjde nový leták, príde upozornenie.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">AI prečíta z letákov potraviny v akcii:</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Naimportuj <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">sql/migracia-3.6.sql</code> cez phpMyAdmin. Bez nej appka beží, len bez Letákov.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V3.6.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v3" data-migration="false" data-search="v3.2.1 oprava menu vymazať v nákupe **nákupný zoznam:** menu vymazať (len kúpené / celý zoznam) sa na telefóne schovalo pod spodnú lištu. teraz sa otvára nahor a položky sú väčšie. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V3.2.1</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">oprava menu Vymazať v nákupe</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Nákupný zoznam:</strong> menu Vymazať (Len kúpené / Celý zoznam) sa na telefóne schovalo pod spodnú lištu. Teraz sa otvára nahor a položky sú väčšie.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V3.2.1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v3" data-migration="false" data-search="v3.2.0 ai zadarmo: groq na prepis hlasu **groq (zadarmo, bez karty):** prepis hlasu z iphonu cez whisper ako prvá voľba, takže hlas nemíňa denný limit gemini. asistent a výživové hodnoty ho použijú ako zálohu, keď gemini minie limit. fotky groq nevie, tie ostávajú na gemini. **mistral** ako ďalšia (platená) služba – asistent, prepis, fotky aj výživa. **vlastné poradie a modely na prepis hlasu** (`ai_prepis_poradie`, `ai_prepis_model_…`). **zrozumiteľná hláška:** keď sú limity všetkých služieb minuté, appka povie „bezplatný limit ai je na dnes minutý…“. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V3.2.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">AI zadarmo: Groq na prepis hlasu</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Groq (zadarmo, bez karty):</strong> prepis hlasu z iPhonu cez Whisper ako prvá voľba, takže hlas nemíňa denný limit Gemini. Asistent a výživové hodnoty ho použijú ako zálohu, keď Gemini minie limit. Fotky Groq nevie, tie ostávajú na Gemini.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Mistral</strong> ako ďalšia (platená) služba – asistent, prepis, fotky aj výživa.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Vlastné poradie a modely na prepis hlasu</strong> (<code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">AI_PREPIS_PORADIE</code>, <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">AI_PREPIS_MODEL_…</code>).</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Zrozumiteľná hláška:</strong> keď sú limity všetkých služieb minuté, appka povie „Bezplatný limit AI je na dnes minutý…“.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V3.2.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v3" data-migration="false" data-search="v3.1.0 nákup z fotky **nákup z fotky:** povedz hlasovému asistentovi „z fotky mi pridaj do nákupu“ a ťukni na odfotiť alebo z galérie. z fotky receptu, kuchárky, nákupného zoznamu alebo jedla pridá suroviny rovno do nákupu (aj z češtiny, preložené). recept sa neukladá, ostatným príde upozornenie na nákup. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V3.1.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">nákup z fotky</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Nákup z fotky:</strong> povedz hlasovému asistentovi „z fotky mi pridaj do nákupu“ a ťukni na Odfotiť alebo Z galérie. Z fotky receptu, kuchárky, nákupného zoznamu alebo jedla pridá suroviny rovno do nákupu (aj z češtiny, preložené). Recept sa neukladá, ostatným príde upozornenie na nákup.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V3.1.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v3" data-migration="true" data-search="v3.0.0 výživové hodnoty **výživové hodnoty na porciu:** v náhľade receptu sú kalórie, bielkoviny, sacharidy, tuky, cukry, nasýtené tuky, vláknina a soľ ako všeobecný odhad zo surovín. hodnoty surovín doplní ai samo (po uložení receptu, cronom alebo tlačidlom v správe → suroviny) a dajú sa ručne opraviť. **asistent pozná výživu:** hlasový asistent aj claude vedia povedať, koľko kalórií či bielkovín má porcia receptu. naimportuj `sql/migracia-3.0.sql` (phpmyadmin → import). v správe → suroviny klikni na **doplniť chýbajúce cez ai**." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V3.0.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">výživové hodnoty</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Výživové hodnoty na porciu:</strong> v náhľade receptu sú kalórie, bielkoviny, sacharidy, tuky, cukry, nasýtené tuky, vláknina a soľ ako všeobecný odhad zo surovín. Hodnoty surovín doplní AI samo (po uložení receptu, cronom alebo tlačidlom v Správe → Suroviny) a dajú sa ručne opraviť.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Asistent pozná výživu:</strong> hlasový asistent aj Claude vedia povedať, koľko kalórií či bielkovín má porcia receptu.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Naimportuj <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">sql/migracia-3.0.sql</code> (phpMyAdmin → Import).</li>
<li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">V Správe → Suroviny klikni na <strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Doplniť chýbajúce cez AI</strong>.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V3.0.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>
          </div>
        </section>

        <section id="group-v2" data-group="v2" class="major-group flex flex-col gap-gutter-md hidden">
          <div class="flex flex-wrap items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
            <div class="flex flex-col gap-gutter-xs">
              <h2 class="font-headline text-headline-md md:text-headline-lg text-light-on-surface dark:text-dark-on-surface">Generácia 2.x</h2>
              <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">Hlasový asistent, Objednané jedlo, kuchárky v PDF a PC rozloženie</p>
            </div>
            <span class="font-mono text-mono-sm text-light-primary dark:text-dark-primary tabular-nums">20 vydaní</span>
          </div>
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-sm md:gap-gutter-md items-start">
            
      <details data-major="v2" data-migration="false" data-search="v2.9.3 nákup z kuchárky bez uloženia receptu **nákup z kuchárky bez receptu:** keď asistentovi povieš, nech pridá do nákupu suroviny receptu z kuchárky (alebo z webu, alebo len „pridaj mlieko a chlieb“), pridá ich rovno do nákupného zoznamu. recept do appky neukladá a ostatným príde len upozornenie na nákup. **české kuchárky po slovensky:** recepty z českých kuchárok asistent vždy prekladá do slovenčiny – názov, suroviny aj postup. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.9.3</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">nákup z kuchárky bez uloženia receptu</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Nákup z kuchárky bez receptu:</strong> keď asistentovi povieš, nech pridá do nákupu suroviny receptu z kuchárky (alebo z webu, alebo len „pridaj mlieko a chlieb“), pridá ich rovno do nákupného zoznamu. Recept do appky neukladá a ostatným príde len upozornenie na nákup.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">České kuchárky po slovensky:</strong> recepty z českých kuchárok asistent vždy prekladá do slovenčiny – názov, suroviny aj postup.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.9.3" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.9.2 asistent nezapisuje z nejasnej reči **hlasový asistent nezapisuje z nejasnej reči:** varenie, nákup ani recept zapíše len na jasný pokyn. pri otázke „kedy sme robili…“ len hľadá a pri nezrozumiteľnej vete sa opýta. keď po zápise zlyhá, povie presne, čo zapísal. **lepší prepis hlasu:** ai pri prepise pozná názvy receptov z appky, takže ich napíše správne. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.9.2</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">asistent nezapisuje z nejasnej reči</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Hlasový asistent nezapisuje z nejasnej reči:</strong> varenie, nákup ani recept zapíše len na jasný pokyn. Pri otázke „kedy sme robili…“ len hľadá a pri nezrozumiteľnej vete sa opýta. Keď po zápise zlyhá, povie presne, čo zapísal.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Lepší prepis hlasu:</strong> AI pri prepise pozná názvy receptov z appky, takže ich napíše správne.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.9.2" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.9.1 spoľahlivejší prepis hlasu na iphone **prepis hlasu z iphonu:** keď prvý model gemini nahrávku neprepíše (preťažený, minutý limit, prázdna odpoveď), skúsia sa ďalšie modely, potom ďalšia služba. admin pri chybe vidí v okne asistenta presný dôvod. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.9.1</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">spoľahlivejší prepis hlasu na iPhone</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Prepis hlasu z iPhonu:</strong> keď prvý model Gemini nahrávku neprepíše (preťažený, minutý limit, prázdna odpoveď), skúsia sa ďalšie modely, potom ďalšia služba. Admin pri chybe vidí v okne asistenta presný dôvod.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.9.1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.9.0 hľadanie so skloňovaním, upozornenie na nákup **hľadanie po slovensky:** nezáleží na páde ani diakritike – „kuraciu cigánsku“ nájde „kuracia cigánska“. keď nič nesedí presne, appka skúsi podobné názvy („rezne“ → „vyprážaný rezeň“). platí vo vyhľadávaní aj pre hlasového asistenta a claude. **upozornenie na nákup:** keď niekto pridá niečo do nákupného zoznamu (aj suroviny receptu alebo cez asistenta), ostatným príde upozornenie. viac položiek za sebou sa zlúči do jedného upozornenia, ťuknutie otvorí nákup. **hlasový asistent na iphone:** namiesto otázky sa ukazovalo „...“ – mikrofón nahrával ticho. opravené; tichá nahrávka sa už neposiela a appka povie, nech to skúsiš znova. admin vidí pod nahrávkou jej dĺžku a hlasitosť a môže si ju vypočuť. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.9.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">hľadanie so skloňovaním, upozornenie na nákup</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Hľadanie po slovensky:</strong> nezáleží na páde ani diakritike – „kuraciu cigánsku“ nájde „Kuracia cigánska“. Keď nič nesedí presne, appka skúsi podobné názvy („rezne“ → „Vyprážaný rezeň“). Platí vo vyhľadávaní aj pre hlasového asistenta a Claude.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Upozornenie na nákup:</strong> keď niekto pridá niečo do nákupného zoznamu (aj suroviny receptu alebo cez asistenta), ostatným príde upozornenie. Viac položiek za sebou sa zlúči do jedného upozornenia, ťuknutie otvorí nákup.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Hlasový asistent na iPhone:</strong> namiesto otázky sa ukazovalo „...“ – mikrofón nahrával ticho. Opravené; tichá nahrávka sa už neposiela a appka povie, nech to skúsiš znova. Admin vidí pod nahrávkou jej dĺžku a hlasitosť a môže si ju vypočuť.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.9.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="true" data-search="v2.8.0 vydanie v2.8.0 hlas na iphone bez reštartu – iphone nahrá otázku a prepíše ju ai na serveri, takže sa dá pýtať viackrát za sebou. nahrávanie skončí samo po chvíli ticha. uložiť do poznámok – asistent pripraví recept alebo nákup a tlačidlo ho pošle do poznámok alebo google keep. kuchárky v pdf – v správe → kuchárky (alebo cez ftp do kucharky/) sa nahrajú kuchárky. asistent aj claude v nich hľadajú, čo uvariť, aj s knihou a stranou. treba spustiť migráciu sql/migracia-2.8.sql." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.8.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.8.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Hlas na iPhone bez reštartu – iPhone nahrá otázku a prepíše ju AI na serveri, takže sa dá pýtať viackrát za sebou. Nahrávanie skončí samo po chvíli ticha.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Uložiť do poznámok – asistent pripraví recept alebo nákup a tlačidlo ho pošle do Poznámok alebo Google Keep.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Kuchárky v PDF – v Správe → Kuchárky (alebo cez FTP do kucharky/) sa nahrajú kuchárky. Asistent aj Claude v nich hľadajú, čo uvariť, aj s knihou a stranou.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Treba spustiť migráciu sql/migracia-2.8.sql.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.8.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.7.3 vydanie v2.7.3 model premýšľa čo najkratšie, ako to dovolí: pri gemini aj openai najprv „minimal“. na pomalý alebo preťažený model sa čaká najviac 25 sekúnd, potom sa skúsi záložný. pre asistenta sa dá nastaviť rýchlejší model zvlášť od receptov z fotky, napr. ai_asistent_model_gemini=gemini-flash-lite-latest v .env. počas čakania okno ukazuje ubehnuté sekundy, aby bolo vidno, že sa niečo deje. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.7.3</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.7.3</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Model premýšľa čo najkratšie, ako to dovolí: pri Gemini aj OpenAI najprv „minimal“.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Na pomalý alebo preťažený model sa čaká najviac 25 sekúnd, potom sa skúsi záložný.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Pre asistenta sa dá nastaviť rýchlejší model zvlášť od receptov z fotky, napr. AI_ASISTENT_MODEL_GEMINI=gemini-flash-lite-latest v .env.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Počas čakania okno ukazuje ubehnuté sekundy, aby bolo vidno, že sa niečo deje.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.7.3" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.7.2 vydanie v2.7.2 základná verzia aplikácie evidencia receptov podľa dokumentácie readme. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.7.2</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.7.2</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Základná verzia aplikácie Evidencia Receptov podľa dokumentácie README.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.7.2" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.7.1 vydanie v2.7.1 hlasový asistent priamo v appke (2.7): mikrofón vo vyhľadávaní receptov, na pc aj v bočnej ponuke, na telefóne aj vo viac. povieš, čo potrebuješ, a odpoveď prečíta telefón slovenským hlasom. vie hľadať recepty, uložiť nový recept, zapísať varenie a pridať suroviny do nákupu. používa ten istý kľúč k ai ako recept z fotky, denný limit ai_asistent_denny_limit (predvolene 100). " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.7.1</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.7.1</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Hlasový asistent priamo v appke (2.7): mikrofón vo vyhľadávaní receptov, na PC aj v bočnej ponuke, na telefóne aj vo Viac. Povieš, čo potrebuješ, a odpoveď prečíta telefón slovenským hlasom. Vie hľadať recepty, uložiť nový recept, zapísať varenie a pridať suroviny do nákupu. Používa ten istý kľúč k AI ako recept z fotky, denný limit AI_ASISTENT_DENNY_LIMIT (predvolene 100).</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.7.1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="true" data-search="v2.7.0 vydanie v2.7.0 hlasový asistent priamo v appke: mikrofón vo vyhľadávaní receptov (na pc aj v bočnej ponuke, na telefóne aj vo viac). povieš, čo potrebuješ – napr. „čo treba kúpiť?“, „kedy sme naposledy robili guláš?“, „navrhni recept na bábovku a ulož ho“ – a odpoveď prečíta telefón slovenským hlasom (na iphone najlepšie laura vylepšená). asistent vie hľadať recepty, uložiť nový recept, zapísať varenie a pridať suroviny do nákupu, všetko pod menom prihláseného. kde rozpoznanie reči nejde, dá sa nadiktovať z klávesnice. používa ten istý kľúč k ai ako recept z fotky, denný limit ai_asistent_denny_limit (predvolene 100). pripojenie k claude (2.6): v nastaveniach / viac → pripojiť k claude si každý vytvorí vlastnú adresu a vloží ju do claude ako vlastný konektor. claude potom vie v appke hľadať a ukladať recepty, zapisovať varenie a pracovať s nákupom. oprava (2.5.1): „naposledy varené“ sa pri novom recepte na iphone neukladalo – pribudli tlačidlá dnes, včera, vymazať a text, čo sa uloží. šípka hore (2.5.2). migrácia migracia-2.6.sql (len pre pripojenie k claude, hlasový asistent databázu nepotrebuje)." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.7.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.7.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Hlasový asistent priamo v appke: mikrofón vo vyhľadávaní receptov (na PC aj v bočnej ponuke, na telefóne aj vo Viac). Povieš, čo potrebuješ – napr. „čo treba kúpiť?“, „kedy sme naposledy robili guláš?“, „navrhni recept na bábovku a ulož ho“ – a odpoveď prečíta telefón slovenským hlasom (na iPhone najlepšie Laura vylepšená). Asistent vie hľadať recepty, uložiť nový recept, zapísať varenie a pridať suroviny do nákupu, všetko pod menom prihláseného. Kde rozpoznanie reči nejde, dá sa nadiktovať z klávesnice. Používa ten istý kľúč k AI ako recept z fotky, denný limit AI_ASISTENT_DENNY_LIMIT (predvolene 100).</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Pripojenie k Claude (2.6): v Nastaveniach / Viac → Pripojiť k Claude si každý vytvorí vlastnú adresu a vloží ju do Claude ako vlastný konektor. Claude potom vie v appke hľadať a ukladať recepty, zapisovať varenie a pracovať s nákupom.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Oprava (2.5.1): „Naposledy varené“ sa pri novom recepte na iPhone neukladalo – pribudli tlačidlá Dnes, Včera, Vymazať a text, čo sa uloží. Šípka hore (2.5.2).</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Migrácia migracia-2.6.sql (len pre Pripojenie k Claude, hlasový asistent databázu nepotrebuje).</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.7.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="true" data-search="v2.6.0 vydanie v2.6.0 základná verzia aplikácie evidencia receptov podľa dokumentácie readme. ai asistent: appka sa dá pripojiť k claude (viac → ai asistent). claude potom na pokyn, aj hlasom, nájde a uloží recept, zapíše varenie a pridá suroviny do nákupu. migrácia migracia-2.6.sql." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.6.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.6.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Základná verzia aplikácie Evidencia Receptov podľa dokumentácie README.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">AI asistent: appka sa dá pripojiť k Claude (Viac → AI asistent). Claude potom na pokyn, aj hlasom, nájde a uloží recept, zapíše varenie a pridá suroviny do nákupu. Migrácia migracia-2.6.sql.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.6.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.5.2 vydanie v2.5.2 šípka hore: keď sa stránka (recepty aj objednané jedlo) posunie aspoň o obrazovku nižšie, vpravo dole sa ukáže okrúhle tlačidlo so šípkou, ktoré vráti na začiatok. na telefóne je nad spodnou lištou, na pc v pravom dolnom rohu. oprava „naposledy varené“ pri pridávaní receptu (2.5.1): na iphone sa dátum často neuložil (safari ukazuje v prázdnom poli dnešný dátum, hoci v ňom nič nie je), a tak bol nový recept „ešte nevarený“. pod poľom pribudli veľké tlačidlá dnes, včera a vymazať a text, čo sa naozaj uloží. najvyšší dátum (dnes) sa nastaví pri každom otvorení formulára, aby appka otvorená v telefóne niekoľko dní neodmietla dnešný dátum. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.5.2</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">15. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.5.2</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Šípka hore: keď sa stránka (recepty aj Objednané jedlo) posunie aspoň o obrazovku nižšie, vpravo dole sa ukáže okrúhle tlačidlo so šípkou, ktoré vráti na začiatok. Na telefóne je nad spodnou lištou, na PC v pravom dolnom rohu.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Oprava „Naposledy varené“ pri pridávaní receptu (2.5.1): na iPhone sa dátum často neuložil (Safari ukazuje v prázdnom poli dnešný dátum, hoci v ňom nič nie je), a tak bol nový recept „ešte nevarený“. Pod poľom pribudli veľké tlačidlá Dnes, Včera a Vymazať a text, čo sa naozaj uloží. Najvyšší dátum (dnes) sa nastaví pri každom otvorení formulára, aby appka otvorená v telefóne niekoľko dní neodmietla dnešný dátum.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.5.2" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="true" data-search="v2.5.0 vydanie v2.5.0 základná verzia aplikácie evidencia receptov podľa dokumentácie readme. objednané jedlo: klik na objednávku otvorí náhľad ako pri recepte (fotka, údaje, čo sme mali), upraviť a zmazať sa dá z neho. hodnotenie hviezdičkami (každý jedno, priemer v zozname aj v náhľade). upozornenie ostatným pri novej objednávke a autorovi pri hodnotení, ťuknutie otvorí náhľad objednávky (aj cez prihlásenie). migrácia migracia-2.5.sql." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.5.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">9. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.5.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Základná verzia aplikácie Evidencia Receptov podľa dokumentácie README.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Objednané jedlo: klik na objednávku otvorí náhľad ako pri recepte (fotka, údaje, čo sme mali), upraviť a zmazať sa dá z neho. Hodnotenie hviezdičkami (každý jedno, priemer v zozname aj v náhľade). Upozornenie ostatným pri novej objednávke a autorovi pri hodnotení, ťuknutie otvorí náhľad objednávky (aj cez prihlásenie). Migrácia migracia-2.5.sql.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.5.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="true" data-search="v2.4.0 vydanie v2.4.0 základná verzia aplikácie evidencia receptov podľa dokumentácie readme. fotka pri objednanom jedle: vo formulári odfotiť alebo z galérie (na pc vybrať fotku), v zozname miniatúra, pri naposledy objednané fotka poslednej objednávky. fotky sa ukladajú do uploads/objfood/ a spracujú sa rovnako ako fotky receptov (zmenšenie, jpeg). pri novej fotke, odstránení alebo zmazaní objednávky sa starý súbor zmaže. migrácia migracia-2.4.sql." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.4.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">9. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.4.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Základná verzia aplikácie Evidencia Receptov podľa dokumentácie README.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Fotka pri objednanom jedle: vo formulári Odfotiť alebo Z galérie (na PC Vybrať fotku), v zozname miniatúra, pri Naposledy objednané fotka poslednej objednávky. Fotky sa ukladajú do uploads/objfood/ a spracujú sa rovnako ako fotky receptov (zmenšenie, JPEG). Pri novej fotke, odstránení alebo zmazaní objednávky sa starý súbor zmaže. Migrácia migracia-2.4.sql.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.4.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.3.1 vydanie v2.3.1 základná verzia aplikácie evidencia receptov podľa dokumentácie readme. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.3.1</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">9. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Vydanie V2.3.1</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Základná verzia aplikácie Evidencia Receptov podľa dokumentácie README.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.3.1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.3.0 verzia 2.3 základná verzia aplikácie evidencia receptov podľa dokumentácie readme. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.3.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">9. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Verzia 2.3</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Základná verzia aplikácie Evidencia Receptov podľa dokumentácie README.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.3.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="true" data-search="v2.2.0 objednané jedlo objednané jedlo: zvlášť od receptov sa dá zapísať jedlo z wolt, bolt food, foodora a podobne (kedy, odkiaľ, reštaurácia, čo sme mali, nepovinne cena). hore je vidno, kedy sme naposledy objednávali a čo, zoznam sa dá prehľadávať a filtrovať podľa služby a pozrieť aj bez internetu. na pc v bočnej ponuke pod receptami, na telefóne v okne viac. zapísať a upraviť môže každý, zmazať ten, kto objednávku zapísal, alebo admin. migrácia migracia-2.2.sql." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.2.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">9. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Objednané jedlo</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Objednané jedlo: zvlášť od receptov sa dá zapísať jedlo z Wolt, Bolt Food, foodora a podobne (kedy, odkiaľ, reštaurácia, čo sme mali, nepovinne cena). Hore je vidno, kedy sme naposledy objednávali a čo, zoznam sa dá prehľadávať a filtrovať podľa služby a pozrieť aj bez internetu. Na PC v bočnej ponuke pod Receptami, na telefóne v okne Viac. Zapísať a upraviť môže každý, zmazať ten, kto objednávku zapísal, alebo admin.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Migrácia migracia-2.2.sql.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.2.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.1.0 správa v rovnakom dizajne ako appka správa vyzerá ako zvyšok appky: na pc bočná ponuka s časťami správy (používatelia, kategórie receptov, suroviny, prevod surovín), na telefóne veľké tlačidlá častí a spodná lišta recepty, pridať, nákup, viac. kategórie receptov majú vlastnú stránku. nové heslo sa zadáva priamo " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.1.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">9. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Správa v rovnakom dizajne ako appka</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Správa vyzerá ako zvyšok appky: na PC bočná ponuka s časťami Správy</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">(Používatelia, Kategórie receptov, Suroviny, Prevod surovín), na telefóne</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">veľké tlačidlá častí a spodná lišta Recepty, Pridať, Nákup, Viac.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Kategórie receptov majú vlastnú stránku. Nové heslo sa zadáva priamo</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.1.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.0.2 dvojité ťuknutie nepriblíži stránku keď na telefóne rýchlo ťukneš dvakrát (napr. pri pridávaní receptu), stránka sa už nepriblíži. ťuknutia navyše reagujú o chlp rýchlejšie. priblíženie dvoma prstami ostáva, kto zle vidí, môže si stránku zväčšiť. posúvanie fotiek v galérii funguje ako doteraz. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.0.2</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">9. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">dvojité ťuknutie nepriblíži stránku</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Keď na telefóne rýchlo ťukneš dvakrát (napr. pri pridávaní receptu),</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">stránka sa už nepriblíži. Ťuknutia navyše reagujú o chlp rýchlejšie.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Priblíženie dvoma prstami ostáva, kto zle vidí, môže si stránku</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">zväčšiť. Posúvanie fotiek v galérii funguje ako doteraz.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.0.2" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.0.1 obsah na pc na celú šírku na veľkej obrazovke sa obsah vedľa bočnej ponuky roztiahne na celú šírku (predtým mal najviac 1400 bodov a vpravo ostával prázdny pás). pribudnú stĺpce kariet, hľadanie a hlavička sú tiež na celú šírku. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.0.1</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">8. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">obsah na PC na celú šírku</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Na veľkej obrazovke sa obsah vedľa bočnej ponuky roztiahne na celú</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">šírku (predtým mal najviac 1400 bodov a vpravo ostával prázdny pás).</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Pribudnú stĺpce kariet, hľadanie a hlavička sú tiež na celú šírku.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.0.1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v2" data-migration="false" data-search="v2.0.0 nové rozloženie na pc nové rozloženie na pc a tablete: vľavo bočná ponuka s tlačidlom pridať recept, receptami, nákupným zoznamom (s počtom), správou a dole nastaveniami (tmavý motív, upozornenia, prihlásenie odtlačkom) a odhlásením. nahrádza hornú lištu so siedmimi tlačidlami a plávajúci " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V2.0.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">8. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">nové rozloženie na PC</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Nové rozloženie na PC a tablete: vľavo bočná ponuka s tlačidlom</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Pridať recept, Receptami, Nákupným zoznamom (s počtom), Správou</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">a dole nastaveniami (tmavý motív, upozornenia, prihlásenie odtlačkom)</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">a odhlásením. Nahrádza hornú lištu so siedmimi tlačidlami a plávajúci</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V2.0.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>
          </div>
        </section>

        <section id="group-v1" data-group="v1" class="major-group flex flex-col gap-gutter-md hidden">
          <div class="flex flex-wrap items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
            <div class="flex flex-col gap-gutter-xs">
              <h2 class="font-headline text-headline-md md:text-headline-lg text-light-on-surface dark:text-dark-on-surface">Generácia 1.x</h2>
              <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">Prvé vydanie, galéria fotiek, offline režim a AI recept z fotky</p>
            </div>
            <span class="font-mono text-mono-sm text-light-primary dark:text-dark-primary tabular-nums">10 vydaní</span>
          </div>
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-sm md:gap-gutter-md items-start">
            
      <details data-major="v1" data-migration="false" data-search="v1.9.0 formulár receptu na telefóne v troch krokoch formulár receptu na telefóne je sprievodca v troch krokoch: základ (názov, kategória ako tlačidlá, čas a porcie s − a +), suroviny (riadky zbalené na „zemiaky — 1 kg“, úprava ceruzkou) a postup a fotka (dlaždice odfotiť a z galérie, odkaz a naposledy varené " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.9.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">8. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">formulár receptu na telefóne v troch krokoch</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Formulár receptu na telefóne je sprievodca v troch krokoch:</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Základ (názov, kategória ako tlačidlá, čas a porcie s − a +),</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Suroviny (riadky zbalené na „Zemiaky — 1 kg“, úprava ceruzkou) a</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Postup a fotka (dlaždice Odfotiť a Z galérie, odkaz a naposledy varené</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.9.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="true" data-search="v1.8.0 verzia 1.8.0 recept z fotky cez ai. na telefóne tlačidlo pridať otvorí sprievodcu: odfotíš jedlo alebo recept z kuchárky a ai navrhne názov, kategóriu, porcie, čas, suroviny s množstvami a postup. suroviny si skontroluješ (úprava, odstránenie, „nemysleli ste …?“, pridanie) a uložíš vyplnený formulár. na pc je vo formulári nového receptu tlačidlo vyplniť z fotky. fotka jedla sa pri uložení pridá do galérie receptu (dá sa odškrtnúť), fotka strany z kuchárky predvolene nie. treba naimportovať sql/migracia-1.8.sql. kým nie je naimportovaná, appka beží a denný limit sa počíta len v rámci prihlásenia." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.8.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">8. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Verzia 1.8.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Recept z fotky cez AI.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Na telefóne tlačidlo Pridať otvorí sprievodcu: odfotíš jedlo alebo recept z kuchárky a AI navrhne názov, kategóriu, porcie, čas, suroviny s množstvami a postup. Suroviny si skontroluješ (úprava, odstránenie, „Nemysleli ste …?“, pridanie) a uložíš vyplnený formulár.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Na PC je vo formulári nového receptu tlačidlo Vyplniť z fotky.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Fotka jedla sa pri uložení pridá do galérie receptu (dá sa odškrtnúť), fotka strany z kuchárky predvolene nie.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Treba naimportovať sql/migracia-1.8.sql. Kým nie je naimportovaná, appka beží a denný limit sa počíta len v rámci prihlásenia.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.8.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="false" data-search="v1.7.0 nové rozloženie pre telefón rozloženie pre telefón. na telefóne je dole lišta so štyrmi veľkými tlačidlami recepty, pridať, nákup a viac namiesto siedmich malých tlačidiel v hlavičke. motív, prihlásenie odtlačkom, upozornenia, správa a odhlásenie sú v okne viac. recepty na telefóne: hlavička s pozdravom a zoradením, kategórie ako veľké tlačidlá, karta s fotkou vľavo a bez malých ikon. náhľad receptu na telefóne je na celú obrazovku s veľkými tlačidlami uvarené a do nákupu, hodnotením hviezdičkami a ponukou „…“ s históriou a zmazaním. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.7.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">8. 11. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">nové rozloženie pre telefón</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Rozloženie pre telefón.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Na telefóne je dole lišta so štyrmi veľkými tlačidlami Recepty, Pridať, Nákup a Viac namiesto siedmich malých tlačidiel v hlavičke. Motív, prihlásenie odtlačkom, upozornenia, Správa a odhlásenie sú v okne Viac.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Recepty na telefóne: hlavička s pozdravom a zoradením, kategórie ako veľké tlačidlá, karta s fotkou vľavo a bez malých ikon.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Náhľad receptu na telefóne je na celú obrazovku s veľkými tlačidlami Uvarené a Do nákupu, hodnotením hviezdičkami a ponukou „…“ s históriou a zmazaním.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.7.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="false" data-search="v1.6.0 verzia 1.6.0 správa surovín a návrh pri preklepe. správa → suroviny: surovinu pridanú pri recepte vie admin zaradiť do kategórie, premenovať, zlúčiť s inou (preklep, iný názov tej istej veci) a zmazať nepoužívanú. zmeny sa prejavia vo všetkých receptoch aj v nákupnom zozname. pri písaní suroviny s preklepom appka ponúkne existujúcu: „nemysleli ste paradajky?“. funguje vo formulári receptu aj v nákupnom zozname. tlačidlo suroviny v správe ukazuje počet surovín bez kategórie. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.6.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">19. 10. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Verzia 1.6.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Správa surovín a návrh pri preklepe.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Správa → Suroviny: surovinu pridanú pri recepte vie admin zaradiť do kategórie, premenovať, zlúčiť s inou (preklep, iný názov tej istej veci) a zmazať nepoužívanú. Zmeny sa prejavia vo všetkých receptoch aj v nákupnom zozname.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Pri písaní suroviny s preklepom appka ponúkne existujúcu: „Nemysleli ste Paradajky?“. Funguje vo formulári receptu aj v nákupnom zozname.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Tlačidlo Suroviny v Správe ukazuje počet surovín bez kategórie.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.6.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="true" data-search="v1.5.0 verzia 1.5.0 prevod jednotiek pri prepočte porcií a kategórie receptov v appke. prepočet porcií prevedie množstvo na jednotku, ktorá sa dá odmerať: 2000 g → 2 kg, 0,13 l → 125 ml, 0,5 pl → 1½ čl, 6 čl → 2 pl. lyžice a kusy sú v zlomkoch (1½ ks). pri pôvodnom počte porcií sa ukazuje presne to, čo je v recepte. nákupný zoznam používa rovnaký prevod a kusy zaokrúhľuje nahor na celé. kategórie receptov spravuje admin v appke (tlačidlo správa): pridať, premenovať, zmeniť poradie a zmazať nepoužívanú. recepty ukazujú názov kategórie. po nasadení naimportuj v phpmyadmin `sql/migracia-1.5.sql`. vytvorí tabuľku kategórií a prenesie do nej doterajších 7 kategórií, recepty sa nemenia. dá sa spustiť aj opakovane. kým migrácia nie je naimportovaná, appka beží s doterajším zoznamom kategórií a v správe sa nedajú upravovať." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.5.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">19. 10. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Verzia 1.5.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Prevod jednotiek pri prepočte porcií a kategórie receptov v appke.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Prepočet porcií prevedie množstvo na jednotku, ktorá sa dá odmerať: 2000 g → 2 kg, 0,13 l → 125 ml, 0,5 PL → 1½ ČL, 6 ČL → 2 PL. Lyžice a kusy sú v zlomkoch (1½ ks). Pri pôvodnom počte porcií sa ukazuje presne to, čo je v recepte.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Nákupný zoznam používa rovnaký prevod a kusy zaokrúhľuje nahor na celé.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Kategórie receptov spravuje admin v appke (tlačidlo Správa): pridať, premenovať, zmeniť poradie a zmazať nepoužívanú. Recepty ukazujú názov kategórie.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Po nasadení naimportuj v phpMyAdmin <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">sql/migracia-1.5.sql</code>. Vytvorí tabuľku kategórií a prenesie do nej doterajších 7 kategórií, recepty sa nemenia. Dá sa spustiť aj opakovane. Kým migrácia nie je naimportovaná, appka beží s doterajším zoznamom kategórií a v Správe sa nedajú upravovať.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.5.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="false" data-search="v1.4.0 verzia 1.4.0 nákupný zoznam sa obnovuje sám. kým je zoznam otvorený, každých 5 sekúnd sa načítajú zmeny od ostatných. keď nakupujú dvaja naraz, vidia odškrtnutia toho druhého. zoznam aj odznak s počtom sa obnovia aj po návrate do appky a po návrate internetu. na pozadí appka nič nenačítava. zoznam pri obnove nebliká a ostane posunutý tam, kde bol. práve odškrtnutá položka neskočí späť. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.4.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">19. 10. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Verzia 1.4.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Nákupný zoznam sa obnovuje sám.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Kým je zoznam otvorený, každých 5 sekúnd sa načítajú zmeny od ostatných. Keď nakupujú dvaja naraz, vidia odškrtnutia toho druhého.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Zoznam aj odznak s počtom sa obnovia aj po návrate do appky a po návrate internetu. Na pozadí appka nič nenačítava.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Zoznam pri obnove nebliká a ostane posunutý tam, kde bol. Práve odškrtnutá položka neskočí späť.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.4.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="false" data-search="v1.3.0 verzia 1.3.0 recepty aj bez internetu. appka si pri každom otvorení uloží kópiu receptov v zariadení. bez internetu ju ukáže s pásikom „bez pripojenia“ a časom uloženia. offline funguje hľadanie, filtre, náhľad receptu, uložené fotky aj prepočet porcií. pridávanie, úpravy, uvarené, hodnotenie a nákupný zoznam potrebujú internet. offline sú ich tlačidlá vyblednuté a po ťuknutí vysvetlia prečo. " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.3.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">19. 10. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Verzia 1.3.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Recepty aj bez internetu.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Appka si pri každom otvorení uloží kópiu receptov v zariadení. Bez internetu ju ukáže s pásikom „Bez pripojenia“ a časom uloženia.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Offline funguje hľadanie, filtre, náhľad receptu, uložené fotky aj prepočet porcií.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Pridávanie, úpravy, Uvarené, hodnotenie a nákupný zoznam potrebujú internet. Offline sú ich tlačidlá vyblednuté a po ťuknutí vysvetlia prečo.</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.3.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="true" data-search="v1.2.0 verzia 1.2.0 automatické testy a nahrávanie na server. po vydaní verzie github spustí testy a ak prejdú, nahrá zmenené súbory na server cez šifrované ftp a overí, že appka beží. testy pri každom nahratí do main: priechod appkou, databáza bez migrácie aj po migrácii, pravidlá pre cache. návrat k staršej verzii: actions → nasadenie na server → run workflow → názov verzie." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.2.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">18. 10. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Verzia 1.2.0</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Automatické testy a nahrávanie na server.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Po vydaní verzie GitHub spustí testy a ak prejdú, nahrá zmenené súbory na server cez šifrované FTP a overí, že appka beží.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Testy pri každom nahratí do main: priechod appkou, databáza bez migrácie aj po migrácii, pravidlá pre cache.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Návrat k staršej verzii: Actions → Nasadenie na server → Run workflow → názov verzie.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.2.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="true" data-search="v1.1.0 galéria fotiek a okno uvarené **galéria fotiek receptu.** ku každému vareniu sa dá pridať nová fotka a staršie ostávajú, každá s dátumom varenia a menom toho, kto ju pridal. na karte receptu je najnovšia fotka a počet fotiek, v náhľade receptu sa medzi nimi listuje šípkami, posúvaním prstom alebo klikom na miniatúru. **okno uvarené.** tlačidlo uvarené otvorí okno s dňom varenia (predvolene dnes, dá sa zvoliť aj skorší deň) a nepovinnou fotkou. spätne zapísané staršie varenie neposunie „naposledy varené“ dozadu. **fotky vo formulári receptu.** doterajšie fotky ako miniatúry, nová fotka sa pridá k ostatným s vlastným dátumom. jednotlivé fotky môže mazať len administrátor. **história receptu** zaznamenáva pridanie aj zmazanie fotky. zálohuj databázu a priečinok `uploads/recipes/`. nahraj nové súbory cez staré. `includes/.env`, `vendor/` a `uploads/recipes/` nechaj tak. v phpmyadmin naimportuj `sql/migracia-1.1.sql`. migrácia vytvorí tabuľku `recipe_photos` a doterajšiu fotku každého receptu prenesie ako prvú fotku galérie. dátum fotky zistí z názvu súboru a autora z histórie receptu. dá sa spustiť aj opakovane. kým migrácia nie je naimportovaná, appka beží ďalej po starom. nová inštalácia: postup je v [[readme](https://claude.ai/chat/readme.md#%c4%8das%c5%a5-a-in%c5%a1tal%c3%a1cia)](readme.md#časť-a-inštalácia), `sql/instalacia.sql` už obsahuje všetko." class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">V1.1.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">18. 10. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">galéria fotiek a okno Uvarené</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Galéria fotiek receptu.</strong> Ku každému vareniu sa dá pridať nová fotka a staršie ostávajú, každá s dátumom varenia a menom toho, kto ju pridal. Na karte receptu je najnovšia fotka a počet fotiek, v náhľade receptu sa medzi nimi listuje šípkami, posúvaním prstom alebo klikom na miniatúru.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Okno Uvarené.</strong> Tlačidlo Uvarené otvorí okno s dňom varenia (predvolene dnes, dá sa zvoliť aj skorší deň) a nepovinnou fotkou. Spätne zapísané staršie varenie neposunie „naposledy varené“ dozadu.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">Fotky vo formulári receptu.</strong> Doterajšie fotky ako miniatúry, nová fotka sa pridá k ostatným s vlastným dátumom. Jednotlivé fotky môže mazať len administrátor.</span></li>
<li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty"><strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">História receptu</strong> zaznamenáva pridanie aj zmazanie fotky.</span></li>
          </ul>
          
          <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-sm flex flex-col gap-gutter-xs">
            <span class="font-label text-label-sm text-light-secondary dark:text-dark-secondary">Aktualizácia a SQL</span>
            <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
              <li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Zálohuj databázu a priečinok <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">uploads/recipes/</code>.</li>
<li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Nahraj nové súbory cez staré. <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">includes/.env</code>, <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">vendor/</code> a <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">uploads/recipes/</code> nechaj tak.</li>
<li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">V phpMyAdmin naimportuj <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">sql/migracia-1.1.sql</code>.</li>
<li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Migrácia vytvorí tabuľku <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">recipe_photos</code> a doterajšiu fotku každého receptu prenesie ako prvú fotku galérie. Dátum fotky zistí z názvu súboru a autora z histórie receptu. Dá sa spustiť aj opakovane. Kým migrácia nie je naimportovaná, appka beží ďalej po starom.</li>
<li class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Nová inštalácia: postup je v [[README](https://claude.ai/chat/README.md#%C4%8Das%C5%A5-a-in%C5%A1tal%C3%A1cia)](README.md#časť-a-inštalácia), <code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">sql/instalacia.sql</code> už obsahuje všetko.</li>
            </ul>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/V1.1.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>

      <details data-major="v1" data-migration="false" data-search="v1.0.0 prvá verzia apka vie to čo je v readme.me " class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
        <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="flex flex-wrap items-center gap-gutter-xs">
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">
                <span class="font-mono text-mono-sm">v1.0.0</span>
              </span>
              <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>
            </div>
            <div class="flex items-center gap-gutter-xs shrink-0">
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">3. 10. 2026</time>
              <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
            </div>
          </div>
          <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance">Prvá verzia</h3>
        </summary>

        <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
          <ul class="flex flex-col gap-gutter-sm">
            <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5" aria-hidden="true">check_circle</span><span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty">Apka vie to čo je v README.me</span></li>
          </ul>
          
          <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Evidencia-Receptov</span>
            <a href="https://github.com/JustMajkiFTW/Evidencia-Receptov/releases/tag/v1.0.0" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">
              <span class="font-label text-label-sm">GitHub release</span>
              <span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span>
            </a>
          </div>
        </div>
      </details>
          </div>
        </section>
      <p id="empty-state" class="hidden text-center py-gutter-xl text-body-lg text-light-on-surface-variant dark:text-dark-on-surface-variant">
        Nenašli sa žiadne vydania zodpovedajúce zadanému filtru.
      </p>
    </main>
  </div>

  <script>
    (function () {
      var root = document.documentElement;
      var themeBtn = document.getElementById('theme-toggle');
      var themeIcon = document.getElementById('theme-icon');
      var tabButtons = Array.prototype.slice.call(document.querySelectorAll('.tab-btn'));
      var groups = document.querySelectorAll('.major-group');
      var searchInput = document.getElementById('release-search');
      var migBtn = document.getElementById('migration-filter');
      var emptyState = document.getElementById('empty-state');

      var activeTab = 'v3';
      var onlyMigration = false;
      var query = '';

      // classList.toggle nevie reťazec s medzerami – rozdelíme ho na jednotlivé triedy
      function setClasses(el, classes, on) {
        classes.split(' ').forEach(function (c) { if (c) el.classList.toggle(c, on); });
      }

      // --- Motív (svetlý / tmavý) ---
      function syncThemeIcon() {
        var isDark = root.classList.contains('dark');
        if (themeIcon) themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
        if (themeBtn) themeBtn.setAttribute('aria-label', isDark ? 'Prepnúť na svetlý režim' : 'Prepnúť na tmavý režim');
      }
      syncThemeIcon();
      if (themeBtn) {
        themeBtn.addEventListener('click', function () {
          var isDark = !root.classList.contains('dark');
          root.classList.toggle('dark', isDark);
          // rovnaký kľúč a atribút ako theme.js v appke, nech je motív všade jednotný
          root.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
          try { localStorage.setItem('nas-theme', isDark ? 'dark' : 'light'); } catch (e) {}
          syncThemeIcon();
        });
      }

      // --- Filtrovanie ---
      var TAB_ON = 'bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary';
      var TAB_OFF = 'text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-lowest dark:hover:bg-dark-surface-container-lowest';
      var MIG_ON = 'bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary';
      var MIG_OFF = 'bg-light-surface-container-lowest dark:bg-dark-surface-container-low text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low';
      var MIG_ICON_ON = 'text-light-on-secondary dark:text-dark-on-secondary';
      var MIG_ICON_OFF = 'text-light-secondary dark:text-dark-secondary';

      function selectTab(key) {
        activeTab = key;
        tabButtons.forEach(function (b) {
          var isSel = b.getAttribute('data-tab') === key;
          b.setAttribute('aria-selected', isSel ? 'true' : 'false');
          b.tabIndex = isSel ? 0 : -1;
          setClasses(b, TAB_OFF, !isSel);
          setClasses(b, TAB_ON, isSel);
          if (isSel && b.scrollIntoView) b.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        });
      }

      function applyFilters() {
        var totalVisible = 0;
        groups.forEach(function (group) {
          var groupMatchesTab = activeTab === 'all' || activeTab === group.getAttribute('data-group');
          var visibleInGroup = 0;
          group.querySelectorAll('.release-card').forEach(function (card) {
            var isMig = card.getAttribute('data-migration') === 'true';
            var hay = card.getAttribute('data-search') || '';
            var show = groupMatchesTab && (!onlyMigration || isMig) && (!query || hay.indexOf(query) !== -1);
            card.classList.toggle('hidden', !show);
            if (show) { visibleInGroup++; totalVisible++; }
            // pri hľadaní otvor nájdené staršie vydania, nech je zhoda hneď vidieť
            if (card.tagName === 'DETAILS') {
              if (query && show) { card.open = true; card.dataset.autoOpen = '1'; }
              else if (!query && card.dataset.autoOpen) { card.open = false; delete card.dataset.autoOpen; }
            }
          });
          group.classList.toggle('hidden', !groupMatchesTab || visibleInGroup === 0);
        });
        if (emptyState) emptyState.classList.toggle('hidden', totalVisible > 0);
      }

      tabButtons.forEach(function (btn, i) {
        btn.addEventListener('click', function () {
          selectTab(btn.getAttribute('data-tab'));
          applyFilters();
        });
        // šípky doľava/doprava medzi kartami
        btn.addEventListener('keydown', function (e) {
          if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
          e.preventDefault();
          var next = tabButtons[(i + (e.key === 'ArrowRight' ? 1 : tabButtons.length - 1)) % tabButtons.length];
          next.focus();
          next.click();
        });
      });

      if (migBtn) {
        var migIcon = migBtn.querySelector('.material-symbols-outlined');
        migBtn.addEventListener('click', function () {
          onlyMigration = !onlyMigration;
          migBtn.setAttribute('aria-pressed', onlyMigration ? 'true' : 'false');
          setClasses(migBtn, MIG_OFF, !onlyMigration);
          setClasses(migBtn, MIG_ON, onlyMigration);
          if (migIcon) {
            setClasses(migIcon, MIG_ICON_OFF, !onlyMigration);
            setClasses(migIcon, MIG_ICON_ON, onlyMigration);
          }
          applyFilters();
        });
      }

      if (searchInput) {
        searchInput.addEventListener('input', function (e) {
          query = (e.target.value || '').trim().toLowerCase();
          if (query && activeTab !== 'all') selectTab('all');
          applyFilters();
        });
      }

      selectTab(activeTab);
      applyFilters();
    })();
</script>


</body></html>
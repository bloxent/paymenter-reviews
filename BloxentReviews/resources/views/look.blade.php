@include('bxreviews::kit')
@once
<style>
.bx-stars { position: relative; display: inline-block; direction: ltr; font-family: Arial, sans-serif; font-size: 1.05rem; line-height: 1; letter-spacing: .1em; color: var(--bx-line); white-space: nowrap; }
.bx-stars::after { content: '★★★★★'; position: absolute; inset: 0 auto 0 0; width: var(--stars); overflow: hidden; color: var(--bx-go, var(--color-primary)); }
.bx-pick { display: inline-flex; flex-direction: row-reverse; direction: ltr; border: 0; padding: 0; margin: 0; }
.bx-pick label { font: 2rem/1 Arial, sans-serif !important; padding-inline: .15rem; color: var(--bx-line); cursor: pointer; transition: color .12s, transform .12s; }
.bx-pick input { position: absolute; opacity: 0; width: 1px !important; height: 1px !important; }
.bx-pick label:hover, .bx-pick label:hover ~ label, .bx-pick label:has(input:checked), .bx-pick label:has(input:checked) ~ label { color: var(--bx-go, var(--color-primary)); }
.bx-pick label:active { transform: scale(.9); }
.bx-pick label:has(input:focus-visible) { outline: 2px solid var(--color-primary); outline-offset: 2px; border-radius: .25rem; }
.bxr-help { display: inline-flex; gap: .5rem; align-items: center; padding: .4rem .8rem; border: 1px solid var(--bx-line); border-radius: var(--bx-small); background: var(--bx-in); color: inherit; font: inherit; font-size: .875rem; cursor: pointer; transition: border-color .12s, transform .12s; }
.bxr-help:hover, .bxr-help[aria-pressed=true] { border-color: var(--bx-go, var(--color-primary)); } .bxr-help:active { transform: scale(.96); }
</style>
@endonce

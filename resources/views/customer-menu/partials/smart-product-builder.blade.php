
{{-- TISH SMART PRODUCT BUILDER V48.2 --}}

<style>

body.tish-paper.tish-product-page
#pickerContainer .picker-group[data-group] {
    display:grid!important;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:8px!important;
    padding:10px 0!important;
    margin:8px 0!important;
    background:transparent!important;
    border:0!important;
    box-shadow:none!important;
}

body.tish-paper.tish-product-page
#pickerContainer .picker-group-head {
    grid-column:1/-1;
    margin-bottom:3px!important;
}

body.tish-paper.tish-product-page
#pickerContainer .option-row[data-modifier] {
    display:grid!important;
    grid-template-columns:minmax(0,1fr) auto;
    align-items:center!important;
    gap:6px!important;
    min-height:66px!important;
    height:auto!important;
    padding:10px!important;
    margin:0!important;
    border:1px solid #ddc5a7!important;
    border-radius:10px!important;
    background:#fff5e54f!important;
    box-sizing:border-box!important;
    cursor:pointer;
}

body.tish-paper.tish-product-page
#pickerContainer .option-row[data-modifier].selected {
    background:#ad1b1112!important;
    border-color:#ac1b13!important;
}

body.tish-paper.tish-product-page
#pickerContainer .option-row .opt-copy {
    grid-row:1;
    grid-column:1;
    min-width:0!important;
    white-space:normal!important;
    overflow-wrap:anywhere;
    font-size:13px!important;
    line-height:1.55!important;
    height:auto!important;
    overflow:visible!important;
}

body.tish-paper.tish-product-page
#pickerContainer .option-row[data-modifier] .mark {
    grid-row:1;
    grid-column:2;
}

body.tish-paper.tish-product-page
#pickerContainer .option-row[data-modifier] .opt-price {
    grid-column:1/-1;
    margin:0!important;
    color:#a51c14!important;
    font-size:13px!important;
    line-height:1.4!important;
}

body.tish-paper.tish-product-page
#pickerContainer .modifier-qty {
    grid-column:1/-1;
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    gap:10px!important;
}

body.tish-paper.tish-product-page
#pickerContainer .modifier-qty button {
    min-width:36px!important;
    min-height:36px!important;
    border-radius:8px!important;
}

body.tish-paper.tish-product-page
#pickerContainer .option-row:focus-visible {
    outline:2px solid #a51c14;
    outline-offset:2px;
}

#tishBuilderSelected {
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    justify-content:center;
    margin:6px 0 12px;
}

#tishBuilderSelected[hidden] {
    display:none!important;
}

#tishBuilderSelected span {
    border:1px solid #d9bc98;
    background:#fff2db;
    color:#871b13;
    border-radius:20px;
    font-size:12px;
    line-height:1.6;
    padding:4px 10px;
}

#tishBuilderLayers {
    position:absolute;
    inset:0;
    pointer-events:none;
    z-index:2;
}

#tishBuilderLayers span {
    position:absolute;
    display:block;
    background-position:center;
    background-size:contain;
    background-repeat:no-repeat;
    pointer-events:none;
    animation:tishBuilderEnter .25s ease-out both;
}

@keyframes tishBuilderEnter {
    from {opacity:0;transform:translateY(-12px) scale(.95)}
    to {opacity:1;transform:translateY(0) scale(1)}
}

/* Actual circular cards and older product cards. */

@media(max-width:600px){

 html body.tish-paper .tish-circle-card .tish-v482-name,
 html body.tish-paper .product .product-body h3 {
    font-size:clamp(12px,3.6vw,16px)!important;
    line-height:1.45!important;
    height:auto!important;
    min-height:0!important;
    max-height:none!important;
    padding-block:1px!important;
    white-space:normal!important;
    overflow:visible!important;
    overflow-wrap:anywhere!important;
    text-overflow:clip!important;
    display:block!important;
    -webkit-line-clamp:unset!important;
    box-sizing:border-box!important;
 }

 html body.tish-paper .tish-circle-card .tish-v482-category,
 html body.tish-paper .product .product-desc {
    font-size:clamp(10px,2.8vw,12px)!important;
    line-height:1.5!important;
    height:auto!important;
    max-height:none!important;
    min-height:0!important;
    padding-block:1px!important;
    white-space:normal!important;
    overflow:visible!important;
 }

 html body.tish-paper .tish-circle-card .tish-v482-text {
    height:auto!important;
    max-height:none!important;
    overflow:visible!important;
 }

 html body.tish-paper .tish-circle-card .tish-v482-name,
 html body.tish-paper .tish-circle-card .tish-v482-category {
    translate:0 var(--tish-v482-shift,0px)!important;
 }

 html body.tish-paper .product .product-price-row {
    flex-shrink:0!important;
    min-height:26px!important;
    margin-top:5px!important;
 }
}

@media(prefers-reduced-motion:reduce){
 #tishBuilderLayers span{animation:none!important}
}

</style>




<style id="tish-card-text-v483">

@media screen and (max-width:600px){

    /* Preserve the original paper circle. */

    html body.tish-paper .tish-circle-card {
        overflow:visible!important;
    }

    /* Separate image from text. */

    html body.tish-paper .tish-circle-image {
        top:14%!important;
        height:30%!important;
        width:68%!important;
        left:16%!important;
    }

    /* Reserve a dedicated area for both labels. */

    html body.tish-paper .tish-circle-info {
        position:absolute!important;
        inset:auto!important;
        top:44%!important;
        bottom:25%!important;
        left:5%!important;
        right:5%!important;
        width:90%!important;
        height:auto!important;
        min-height:0!important;
        max-height:none!important;
        display:flex!important;
        flex-direction:column!important;
        align-items:center!important;
        justify-content:center!important;
        gap:2px!important;
        margin:0!important;
        padding:1px 0!important;
        overflow:visible!important;
        transform:none!important;
        box-sizing:border-box!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-name {
        width:100%!important;
        max-width:100%!important;
        height:auto!important;
        min-height:0!important;
        max-height:none!important;
        font-size:clamp(11.5px,7.4cqw,15px)!important;
        font-weight:900!important;
        line-height:1.35!important;
        margin:0!important;
        padding:0 2px 1px!important;
        white-space:normal!important;
        overflow-wrap:break-word!important;
        word-break:normal!important;
        display:-webkit-box!important;
        -webkit-line-clamp:2!important;
        -webkit-box-orient:vertical!important;
        overflow:hidden!important;
        text-align:center!important;
        box-sizing:border-box!important;
        flex-shrink:0!important;
        translate:none!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-category {
        width:100%!important;
        height:auto!important;
        min-height:0!important;
        max-height:none!important;
        font-size:clamp(9px,6cqw,11px)!important;
        line-height:1.45!important;
        margin:0!important;
        padding:0 2px 1px!important;
        white-space:nowrap!important;
        text-overflow:ellipsis!important;
        overflow:hidden!important;
        flex-shrink:0!important;
        box-sizing:border-box!important;
        translate:none!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-price {
        top:76%!important;
    }

    /* Older cards remain supported. */

    html body.tish-paper .product .product-body h3 {
        line-height:1.4!important;
        height:auto!important;
        max-height:none!important;
        padding-bottom:2px!important;
    }

    html body.tish-paper .product .product-desc {
        line-height:1.45!important;
        padding-bottom:2px!important;
    }
}

</style>


<style id="tish-card-center-v4831">

@media screen and (max-width:600px){

    html body.tish-paper .tish-circle-card
    .tish-circle-info {
        position:absolute!important;
        left:5%!important;
        right:5%!important;
        width:90%!important;
        inset-inline-start:5%!important;
        inset-inline-end:5%!important;
        margin:0!important;
        padding:0!important;
        display:flex!important;
        flex-direction:column!important;
        align-items:center!important;
        justify-content:center!important;
        text-align:center!important;
        transform:none!important;
        translate:none!important;
        gap:2px!important;
        box-sizing:border-box!important;
    }

    html body.tish-paper .tish-circle-card
    :is(.tish-circle-name,.tish-circle-category) {
        width:100%!important;
        max-width:100%!important;
        align-self:center!important;
        text-align:center!important;
        text-indent:0!important;
        margin:0!important;
        padding-inline:0!important;
        position:relative!important;
        inset:auto!important;
        transform:none!important;
        translate:none!important;
        box-sizing:border-box!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-name {
        line-height:1.4!important;
        padding-bottom:2px!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-category {
        line-height:1.4!important;
    }
}

</style>






<style id="tish-card-layout-v4941">

@media(max-width:600px){

    /* Original TISH circular card. */

    html body.tish-paper .tish-circle-card
    .tish-circle-image {
        position:absolute!important;
        top:13%!important;
        bottom:auto!important;
        left:16%!important;
        right:auto!important;
        width:68%!important;
        height:41%!important;
        margin:0!important;
        padding:0!important;
        transform:none!important;
        display:grid!important;
        place-items:center!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-image img {
        object-fit:contain!important;
        object-position:center!important;
        max-width:100%!important;
        max-height:100%!important;
    }

    /* Dedicated space for Arabic product names. */

    html body.tish-paper .tish-circle-card
    .tish-circle-info {
        position:absolute!important;
        top:55%!important;
        bottom:auto!important;
        left:11%!important;
        right:auto!important;
        width:78%!important;
        height:25%!important;
        margin:0!important;
        padding:0!important;
        transform:none!important;
        display:flex!important;
        flex-direction:column!important;
        justify-content:center!important;
        align-items:center!important;
        gap:2px!important;
        text-align:center!important;
        overflow:visible!important;
        box-sizing:border-box!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-name {
        display:block!important;
        width:100%!important;
        height:auto!important;
        min-height:0!important;
        max-height:none!important;
        flex:0 0 auto!important;
        margin:0!important;
        padding:0 2px!important;
        font-size:clamp(11px,6.7cqw,17px)!important;
        line-height:1.25!important;
        font-weight:900!important;
        text-align:center!important;
        white-space:normal!important;
        overflow:visible!important;
        overflow-wrap:anywhere!important;
        -webkit-line-clamp:unset!important;
        box-sizing:border-box!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-category {
        display:block!important;
        width:100%!important;
        height:auto!important;
        max-height:none!important;
        margin:0!important;
        padding:0!important;
        font-size:clamp(9px,5.2cqw,12px)!important;
        line-height:1.25!important;
        font-weight:700!important;
        text-align:center!important;
        white-space:nowrap!important;
        text-overflow:ellipsis!important;
        overflow:hidden!important;
    }

    /* Keep the original paper price and cart artwork. */

    html body.tish-paper .tish-circle-card
    .tish-circle-price {
        top:82%!important;
        bottom:auto!important;
        height:12%!important;
        min-height:0!important;
        display:flex!important;
        align-items:center!important;
        justify-content:center!important;
        line-height:1.15!important;
    }

    html body.tish-paper .tish-circle-card
    .tish-circle-add {
        top:82%!important;
        bottom:auto!important;
        height:12%!important;
        min-height:0!important;
        margin-top:0!important;
    }

}

</style>


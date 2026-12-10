# TISH inventory and recipes — checkpoint 2026-12-10

Status: PAUSED by user. Resume from this checkpoint, not from the beginning.
Production: srv2185190, /home/user/htdocs/srv2185190.hstgr.cloud, letstish.com; PHP runs as user.
Deployment checkout: /tmp/tish-deploy.HuBqQ7, branch deploy/tish-addons-center-20261208. Production directory is not a Git checkout. Use guarded scripts and backups; do not git pull into production.

## Last confirmed execution
Commit 2e7dce057bba1e490f7955e6eeae6d7556001913, scripts/admin/tish-coleslaw-production-draft-v1.php.
Result INCOMPLETE_PRODUCTION_DRAFT_SAVED: sale product 165, prepared output 292, recipe 129, barcode 2000897972129, 9 linked ingredients and 3 unresolved, provisional yield 3.5 kg, unknown sale portion, no image. Audit storage/app/private/tish-raw-images/coleslaw-draft-20261209-224505-25b194.json.
No approval, inventory, sale recipe, menu mode or price changes.

## Current recipe coverage (last confirmed recovery V2)
36 active nonraw products, 27 have current recipes (3 approved active, 24 draft-only; wings have partial variant coverage), 9 have no sale recipe. Coleslaw production draft 129 does NOT close sale recipe gap for 165.
Missing sale recipes: 165 coleslaw (production draft exists), 166 JR Tish, 172 Fanta, 173 TISH Sunrise, 174 TISH Green, 175 TISH Royal, 176 TISH Fresh, 178 mineral water, 198 espresso. Missing wings variant: product 210 variant 3 Dynamite.
Fanta and mineral water may be packaged direct stock, verify rather than invent recipes. Royal was not available at last audit.
66 historical recipes point to deleted/noncurrent products; preserve history. No bulk activation.

## Confirmed saved drafts
- 117 West House (152), kitchen sheet corrected: toast 3 pcs, light mayo 288 50g, lettuce 96 50g, tomato 97 50g, avocado 142 50g, egg mayo 283 50g, salami 219 60g, breast 199 50g. Sauce/salami weights and butter pending.
- 118 Golden Omelet (177), historical draft 27 copied, 5 ingredients. Need original sheet; creamy sauce 146 vs prepared 281 and cheese 147 need confirmation.
- 119 London Bageat (158): baguette 138 1pc (assumed), light mayo 288 30g, lettuce 96 30g, tomato 97 30g, pastrami 144 36g (user estimate), white cheddar 179 2pc, breast 199 50g. V2 confirmed. Separate slice material 291 retained inactive, not used in London; no duplicate stock.
- 120 fries (200): 194 150g per dish; oil/waste and existing finished stock need review.
- 121 grilled chicken (170), 122 crispy chicken (208), 123 buffalo chicken (209): historical drafts 31/32/30 restored. Common: bun 83 1pc, lettuce 96 20g, tomato 97 30g, pickle 99 15g, burger sauce 101 25g, fillet 86 180g. Crispy/buffalo add breadcrumbs 112 35g and oil 109 15mL; buffalo adds sauce 104 35g. Verify actual kitchen and 86 vs 199, 101 vs 285.
- 124 onion rings (196) -> prepared 195 1pc; 125 mozzarella (197) -> prepared 181 1pc. Verify portion and oil.
- 126 Buffalo sauce (202) -> raw 104 0.001kg per gram sale unit, not a serving assumption.
- 127 wings (210 variant 1 BBQ): wings 87 250g, BBQ 102 40g, oil 109 20mL; 128 variant 2 Buffalo same wings/oil and sauce 104 40g. Historical portions; variant 3 missing.
- 129 Coleslaw production (292): white cabbage 114 1.5kg, red cabbage 188 .5kg, carrot 115 .5kg, sugar 186 .2kg, mayo 116 .8kg, salt 274 .005kg, raisins 189 .1kg, almonds 190 .1kg, walnuts 191 .1kg. Pending: vinegar 192 150g (stock L), citric acid 5g identity, row 9 appears سيرج 20g (not confirmed; no mapping to sumac). Full written inputs 3.980kg; provisional footer yield 3.5kg; handwritten cost 62 ILS not current stock cost. Sale portion unknown. Image pending.
- Breakfast other drafts 79 Baladi Bite, 80 Catchy Tuna Baguette, 81 Athena.
- Burger drafts 82 classic (169), 83 smash (164), 84 mixed (161), 85 caramelized (160), 86 Texas (162), 87 BBQ (163). Patty production drafts 88/89. Older approved active 76/77 for caramelized/Texas, but menu uses product stock.
- Kitchen drafts 95 dynamite, 96 creamy, 97 caramelized onion, 98 smash, 99 TISH sauce, 101 onion rings, 102 Cuban, 103 Caesar, 104 Greek, 105 egg mayo, 106 caramel, 107 garlic mayo, 108 mozzarella, 109 chicken Caesar, 110 light mayo. 99 corrected to raw onion 98 .2kg instead of caramelized 184. 110 latest sheet: feta 50g, olive oil provisional .022L (20g), honey 20g, lemon juice 20g provisional mapping, mayo 250g, oregano 2g; theoretical yield .362kg. 105 matches sheet: 3 eggs, 100g mayo, 2g white pepper; recorded yield .252kg unmeasured. 111–116 sauce sale drafts. Keep review guards. No mass activation.

## Inventory and image status
Original recipe ingredient image library 101/101 and EAN13 101/101 confirmed; some pictures illustrative or imperfect references, not verified supplier photos. Subsequent pastrami slice 291 has image/barcode, coleslaw 292 has barcode but no image. Newly used coleslaw ingredients need refreshed coverage audit, not claim 101/101 still current.
Stock count #1 in_progress. Confirmed physical draft quantities: beef 85 20kg vs system 1.7kg expired; white cheddar 179 400pc (40 packs x10); yellow 180 3600pc (360 packs x10); patties 212 125pc (90g), 213 33pc (140g). Costs, lots, expiry and fate of old 1.7kg not confirmed. Do not approve without these. Pastrami 144 3kg draft, not available stock. Other count items pending.
Fries 194 approved 42.5kg, 17 bags x2.5kg, 75 ILS/bag, 30 ILS/kg, expiry 2028-02-28, batch TISH-FRIES-OPEN-20261209, value 1275 ILS at approval; do not rerun. 80g included in lunch meals (not breakfast/drinks); 150g paid extra or standalone; lunch + extra 230g. Still need add 80g to correct lunch recipes and reconcile independent finished stock 200, last audit 44 pieces/dishes.
Pending modifier rebind beef 90/140 from 85 to 212/213 after stock readiness; smoked sauce 101 vs 285 requires identity confirmation. Cheese stock pending; do not bypass availability guards.
V6 dependency audit reported no potential cycles, sale plans still mostly direct finished-product deduction; active recipe presence does not prove recipe stock mode. Validate production expiry, FEFO, units, costing, reservations, POS/QR sale/cancel and no double deductions before activation.

## Resume order
1. Receive remaining kitchen recipes together: JR Tish, coleslaw serving/3 pending items, Dynamite wings, four house drinks and espresso. Verify direct-stock Fanta/water. Keep uncertain data as draft notes, never invent portion.
2. Complete kitchen review/units/yields and ingredient identity; reconcile stock counts, costs and lots.
3. Link prepared components and correct patties/modifiers, add lunch fries, reconcile old finished stock without duplicate stock.
4. Test production and sales end-to-end in controlled transactions; approve only verified recipes and switch menu inventory modes carefully.
5. Reaudit images/barcodes and recipe coverage.
No server work or ongoing automation requested for this pause.

## Resume phrase
"نكمل TISH من نقطة توقف وصفات المخزون 10-12-2026"

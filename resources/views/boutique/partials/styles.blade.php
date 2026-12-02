<style>
/* ═══════════════════════════════════════════
   BOUTIQUE — styles communs
═══════════════════════════════════════════ */
.shop-hero { background: var(--vert); padding: 40px 0; color: #fff; }
.shop-hero h1 { font-family: var(--font-titre); font-size: clamp(1.7rem, 4vw, 2.4rem); }
.shop-hero p  { color: rgba(255,255,255,.8); font-size: .92rem; margin-top: 8px; max-width: 560px; }
.shop-wrap { padding: 32px 0 64px; background: var(--sable, #F1ECE0); min-height: 50vh; }

.shop-alert { padding: 12px 16px; border-radius: 10px; font-size: .88rem; margin-bottom: 20px; display: flex; gap: 10px; align-items: flex-start; }
.shop-alert--ok  { background: #E8F5E9; color: #1B5E20; }
.shop-alert--err { background: #FFEBEE; color: #B71C1C; }

/* — Filtres — */
.shop-filters { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 26px; }
.shop-chip {
    padding: 8px 18px; border-radius: 20px; font-size: .82rem; font-weight: 600;
    border: 1.5px solid var(--border); color: var(--text-l); background: #fff; transition: all .2s;
}
.shop-chip:hover { border-color: var(--vert); color: var(--vert); }
.shop-chip.is-active { background: var(--vert); border-color: var(--vert); color: #fff; }

/* — Grille produits — */
.shop-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 24px; }
.shop-card {
    background: #fff; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column;
    box-shadow: 0 1px 3px rgba(15,61,20,.06); transition: transform .3s, box-shadow .3s;
}
.shop-card:hover { transform: translateY(-5px); box-shadow: 0 18px 36px rgba(15,61,20,.14); }
.shop-card-img { position: relative; aspect-ratio: 1/1; background: var(--gris-c); overflow: hidden; }
.shop-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
.shop-card:hover .shop-card-img img { transform: scale(1.06); }
.shop-noimg { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: var(--border); }
.shop-badge {
    position: absolute; top: 12px; left: 12px; background: rgba(27,94,32,.92); color: #fff;
    padding: 4px 11px; border-radius: 20px; font-size: .64rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
}
.shop-badge--out { left: auto; right: 12px; background: rgba(198,40,40,.92); }
.shop-card-body { padding: 16px 18px 18px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
.shop-card-name { font-family: var(--font-titre); font-size: 1.02rem; font-weight: 700; line-height: 1.3; color: var(--text); }
.shop-price { font-weight: 800; color: var(--vert); font-size: 1.05rem; }
.shop-empty { text-align: center; padding: 56px 20px; color: var(--text-l); }
.shop-empty i { font-size: 2.6rem; color: var(--border); display: block; margin-bottom: 12px; }

/* — Fiche produit — */
.shop-detail { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: start; }
.shop-detail-img { background: #fff; border-radius: 14px; overflow: hidden; aspect-ratio: 1/1; box-shadow: 0 1px 3px rgba(15,61,20,.06); }
.shop-detail-img img { width: 100%; height: 100%; object-fit: cover; }
.shop-detail-type { font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--gris-t); }
.shop-detail h1 { font-family: var(--font-titre); font-size: clamp(1.5rem, 3vw, 2.1rem); line-height: 1.2; margin: 6px 0 10px; }
.shop-detail .shop-price { font-size: 1.5rem; margin-bottom: 14px; display: block; }
.shop-desc { font-size: .92rem; line-height: 1.7; color: var(--text-l); margin-bottom: 22px; }

.shop-label { font-size: .82rem; font-weight: 700; margin-bottom: 8px; display: block; }
.shop-variants { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
.shop-variant input { position: absolute; opacity: 0; pointer-events: none; }
.shop-variant span {
    display: inline-block; padding: 9px 16px; border: 1.5px solid var(--border); border-radius: 10px;
    font-size: .85rem; font-weight: 600; cursor: pointer; background: #fff; transition: all .15s;
}
.shop-variant input:checked + span { border-color: var(--vert); background: rgba(27,94,32,.08); color: var(--vert); }
.shop-variant input:disabled + span { opacity: .45; text-decoration: line-through; cursor: not-allowed; }
.shop-variant input:focus-visible + span { outline: 2px solid var(--jaune); outline-offset: 2px; }

.shop-qty { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
.shop-qty input { width: 84px; padding: 10px 12px; border: 1.5px solid var(--border); border-radius: 10px; font-size: .95rem; }

.shop-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%;
    padding: 14px 22px; border-radius: 10px; border: none; cursor: pointer;
    background: var(--vert); color: #fff; font-size: .95rem; font-weight: 700; transition: background .2s;
}
.shop-btn:hover { background: var(--vert-l); }
.shop-btn:disabled, .shop-btn[disabled] { opacity: .55; cursor: not-allowed; }
.shop-btn--ghost { background: transparent; color: var(--vert); border: 2px solid var(--vert); }
.shop-btn--ghost:hover { background: var(--vert); color: #fff; }
.shop-btn--inline { width: auto; }

.shop-section-title { font-family: var(--font-titre); font-size: 1.4rem; margin: 48px 0 18px; }

/* — Panier & commande — */
.shop-layout { display: grid; grid-template-columns: 1.6fr 1fr; gap: 28px; align-items: start; }
.shop-box { background: #fff; border-radius: 14px; padding: 22px; box-shadow: 0 1px 3px rgba(15,61,20,.06); }
.shop-box h2 { font-family: var(--font-titre); font-size: 1.2rem; margin-bottom: 16px; }
.shop-summary { position: sticky; top: 90px; }

.cart-line { display: flex; gap: 16px; padding: 16px 0; border-bottom: 1px solid var(--gris-c); align-items: flex-start; }
.cart-line:first-of-type { padding-top: 0; }
.cart-line:last-child { border-bottom: none; padding-bottom: 0; }
.cart-thumb { width: 84px; height: 84px; border-radius: 10px; overflow: hidden; flex-shrink: 0; background: var(--gris-c); }
.cart-thumb img { width: 100%; height: 100%; object-fit: cover; }
.cart-info { flex: 1; min-width: 0; }
.cart-name { font-weight: 700; font-size: .95rem; line-height: 1.3; }
.cart-sub  { font-size: .8rem; color: var(--gris-t); margin: 2px 0 8px; }
.cart-warn { font-size: .78rem; color: #C62828; font-weight: 600; margin-bottom: 8px; }
.cart-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.cart-actions select { padding: 7px 10px; border: 1.5px solid var(--border); border-radius: 8px; font-size: .85rem; }
.cart-link-btn { background: none; border: none; color: var(--rouge); font-size: .8rem; font-weight: 600; cursor: pointer; padding: 4px; }
.cart-link-btn:hover { text-decoration: underline; }
.cart-total-line { font-weight: 800; font-size: .95rem; white-space: nowrap; }

.sum-row { display: flex; justify-content: space-between; font-size: .9rem; padding: 6px 0; color: var(--text-l); }
.sum-row--total { font-size: 1.1rem; font-weight: 800; color: var(--text); border-top: 1px solid var(--gris-c); margin-top: 8px; padding-top: 14px; }

/* — Formulaire de commande — */
.shop-field { margin-bottom: 16px; }
.shop-field label { display: block; font-size: .82rem; font-weight: 700; margin-bottom: 6px; }
.shop-field input, .shop-field textarea {
    width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px;
    font-size: .92rem; font-family: inherit; outline: none; transition: border-color .2s, box-shadow .2s;
}
.shop-field input:focus, .shop-field textarea:focus { border-color: var(--vert); box-shadow: 0 0 0 3px rgba(27,94,32,.12); }
.shop-field .err { color: #C62828; font-size: .78rem; margin-top: 4px; }
.shop-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.shop-secure { font-size: .78rem; color: var(--gris-t); text-align: center; margin-top: 12px; line-height: 1.5; }

/* — Page de retour — */
.shop-status { text-align: center; padding: 36px 24px; }
.shop-status-icon { width: 76px; height: 76px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 16px; }
.shop-status-icon--ok   { background: #E8F5E9; color: #2E7D32; }
.shop-status-icon--wait { background: #FFF8E1; color: #F9A825; }
.shop-status-icon--err  { background: #FFEBEE; color: #C62828; }
.shop-status h2 { font-family: var(--font-titre); font-size: 1.5rem; margin-bottom: 8px; }
.shop-status p { color: var(--text-l); font-size: .92rem; line-height: 1.6; max-width: 480px; margin: 0 auto 6px; }
.shop-num { display: inline-block; margin: 10px 0 18px; padding: 8px 16px; background: var(--gris-c); border-radius: 8px; font-family: monospace; font-weight: 700; letter-spacing: .04em; }
.shop-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 18px; }

@media (max-width: 900px) {
    .shop-detail { grid-template-columns: 1fr; gap: 24px; }
    .shop-layout { grid-template-columns: 1fr; }
    .shop-summary { position: static; }
}
@media (max-width: 640px) {
    .shop-grid { grid-template-columns: repeat(2, 1fr); gap: 14px; }
    .shop-card-body { padding: 12px 12px 14px; }
    .shop-card-name { font-size: .9rem; }
    .shop-row-2 { grid-template-columns: 1fr; gap: 0; }
    .cart-thumb { width: 68px; height: 68px; }
    .shop-box { padding: 18px; }
}
</style>

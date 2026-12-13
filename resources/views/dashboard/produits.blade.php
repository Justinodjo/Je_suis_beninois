{{-- ══════════════════════════════════════════
   DASHBOARD — BOUTIQUE : PRODUITS
   Route: GET /dashboard/produits → DashboardController@produits
══════════════════════════════════════════ --}}
@extends('layouts.dashboard')
@section('title','Produits')
@section('page_title','Produits')
@section('breadcrumb')
<span class="sep">/</span> <span>Boutique</span> <span class="sep">/</span> <span>Produits</span>
@endsection

@section('topbar_actions')
<button onclick="openProduitModal()" class="btn-d primary">
    <i class="fa-solid fa-plus"></i> Nouveau produit
</button>
@endsection

@section('content')

<div class="table-wrap">
    <div class="table-top">
        <div>
            <div class="sec-title">
                <i class="fa-solid fa-shirt" style="color:var(--dv-l);margin-right:6px;"></i>Produits de la boutique
            </div>
            <div class="sec-sub" id="produitsCount">— produits</div>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Produit</th>
                <th>Prix</th>
                <th>Stock</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="produitsBody">
            <tr><td colspan="5" style="text-align:center;padding:32px;color:var(--text-d);">
                <i class="fa-solid fa-spinner fa-spin"></i> Chargement…
            </td></tr>
        </tbody>
    </table>
</div>

{{-- ══ MODAL PRODUIT ══ --}}
<div class="modal-back" id="produitModal" onclick="if(event.target===this)closeProduitModal()">
    <div class="modal" style="max-width:620px;">
        <div class="modal-head">
            <div class="modal-title" id="produitModalTitle">
                <i class="fa-solid fa-shirt" style="color:var(--dy);margin-right:8px;"></i>Nouveau produit
            </div>
            <button class="modal-x" onclick="closeProduitModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="modal-body">
            <input type="hidden" id="pr-id">

            <div class="f-group">
                <label class="f-label">Nom du produit *</label>
                <input type="text" id="pr-nom" class="f-control" placeholder="Ex. : Casquette « Je Suis Béninois »">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="f-group">
                    <label class="f-label">Type *</label>
                    <select id="pr-type" class="f-control">
                        @foreach(config('boutique.types') as $cle => $libelle)
                            <option value="{{ $cle }}">{{ $libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="f-group">
                    <label class="f-label">Prix (FCFA) *</label>
                    <input type="number" id="pr-prix" class="f-control" min="0" step="1" placeholder="5000">
                </div>
            </div>

            <div class="f-group">
                <label class="f-label">Description</label>
                <textarea id="pr-description" class="f-control" rows="3" maxlength="3000"
                          placeholder="Matière, coloris, entretien…"></textarea>
            </div>

            <div class="f-group">
                <label class="f-label">Photo * (JPG, PNG ou WebP — 3 Mo max)</label>
                <input type="file" id="pr-image" class="f-control" accept="image/jpeg,image/png,image/webp"
                       onchange="previewProduitImage(this)">
                <img id="prPreview" alt="" style="display:none;margin-top:8px;max-width:100%;max-height:140px;border-radius:8px;">
                <div class="f-hint" id="prImageHint"></div>
            </div>

            <div class="f-group">
                <label class="f-label">Photos supplémentaires (8 au maximum, pour le diaporama)</label>
                <div id="prExtras" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;"></div>
                <input type="file" id="pr-images" class="f-control" accept="image/jpeg,image/png,image/webp" multiple
                       onchange="previewNouvellesPhotos(this)">
                <div id="prNouvelles" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;"></div>
                <div class="f-hint">
                    La photo principale ci-dessus s'affiche en premier, suivie de ces photos.
                    Cliquez sur la croix d'une photo existante pour la retirer (effectif à l'enregistrement).
                </div>
            </div>

            <div class="f-group">
                <label class="f-label">Variantes : taille, couleur, stock *</label>
                <div id="varList"></div>
                <button type="button" class="btn-d outline" onclick="addVariante()">
                    <i class="fa-solid fa-plus"></i> Ajouter une variante
                </button>
                <div class="f-hint">
                    Exemple : M · Noir · 10. Pour un produit sans taille ni couleur (porte-clé),
                    garde une seule ligne, laisse taille et couleur vides et indique le stock.
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="f-group">
                    <label class="f-label">Statut</label>
                    <select id="pr-statut" class="f-control">
                        <option value="actif">Actif (visible dans la boutique)</option>
                        <option value="inactif">Inactif (masqué)</option>
                    </select>
                </div>
                <div class="f-group">
                    <label class="f-label">Ordre d'affichage</label>
                    <input type="number" id="pr-ordre" class="f-control" min="0" value="0">
                </div>
            </div>
        </div>

        <div class="modal-foot">
            <button onclick="closeProduitModal()" class="btn-d outline">
                <i class="fa-solid fa-xmark"></i> Annuler
            </button>
            <button onclick="saveProduit()" class="btn-d primary" id="produitSaveBtn">
                <i class="fa-solid fa-floppy-disk"></i> Enregistrer
            </button>
        </div>
    </div>
</div>

@endsection

@php
    $typeLabels = config('boutique.types');
@endphp
@push('scripts')
<script>
const TYPES = @json($typeLabels);
const fcfa = n => Number(n || 0).toLocaleString('fr-FR') + ' FCFA';

async function loadProduits() {
    const r = await apiFetch('/api/v1/produits', { headers: { Accept: 'application/json' } });
    const produits = await r.json();

    document.getElementById('produitsCount').textContent =
        `${produits.length} produit${produits.length > 1 ? 's' : ''}`;

    document.getElementById('produitsBody').innerHTML = produits.length ? produits.map(p => {
        const stock = (p.variantes || []).reduce((s, v) => s + (v.stock || 0), 0);
        const stockHtml = stock > 0
            ? `<span style="font-family:var(--fm);">${stock}</span> <span style="color:var(--text-d);font-size:.74rem;">(${(p.variantes || []).length} variante${(p.variantes || []).length > 1 ? 's' : ''})</span>`
            : '<span style="color:#C62828;font-weight:700;">Rupture</span>';
        const actif = p.statut === 'actif';

        return `
        <tr>
            <td>
                <div class="td-main">
                    <img class="td-thumb" src="${esc(p.image_url || '')}" alt="">
                    <div>
                        <div class="td-name">${esc(p.nom)}</div>
                        <div class="td-sub">${esc(TYPES[p.type] || p.type)} · ${1 + (p.images || []).length} photo${(p.images || []).length ? 's' : ''}</div>
                    </div>
                </div>
            </td>
            <td style="font-family:var(--fm);font-size:.82rem;">${fcfa(p.prix)}</td>
            <td>${stockHtml}</td>
            <td><span style="font-size:.72rem;font-weight:700;color:${actif ? '#4CAF50' : '#999'};"><svg width="8" height="8" viewBox="0 0 8 8" aria-hidden="true" style="vertical-align:middle;margin-right:5px"><circle cx="4" cy="4" r="4" fill="currentColor"/></svg>${actif ? 'Actif' : 'Inactif'}</span></td>
            <td>
                <div class="td-actions">
                    <button class="ab ab-edit" title="Modifier" onclick="editProduit(${esc(JSON.stringify(p))})">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <button class="ab ab-del" title="Supprimer"
                            onclick="confirmDelete('/api/v1/produits/${p.id}',${esc(JSON.stringify(p.nom))})">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>`;
    }).join('') : `<tr><td colspan="5">
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-shirt"></i></div>
            <div class="empty-msg">Aucun produit pour le moment</div>
        </div></td></tr>`;
}

/* ── Variantes ── */
function addVariante(v = {}) {
    const row = document.createElement('div');
    row.className = 'var-row';
    row.dataset.id = v.id || '';
    row.style.cssText = 'display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) 84px 36px;gap:8px;margin-bottom:8px;align-items:center;';
    row.innerHTML = `
        <input type="text"   class="f-control v-taille"  placeholder="Taille (S, M, L…)" maxlength="20" value="${esc(v.taille || '')}">
        <input type="text"   class="f-control v-couleur" placeholder="Couleur" maxlength="30" value="${esc(v.couleur || '')}">
        <input type="number" class="f-control v-stock"   placeholder="Stock" min="0" value="${v.stock ?? ''}">
        <button type="button" class="ab ab-del" title="Retirer cette variante" onclick="this.closest('.var-row').remove()">
            <i class="fa-solid fa-xmark"></i>
        </button>`;
    document.getElementById('varList').appendChild(row);
}

function collectVariantes() {
    return [...document.querySelectorAll('#varList .var-row')].map(row => ({
        id:      row.dataset.id ? Number(row.dataset.id) : null,
        taille:  row.querySelector('.v-taille').value.trim(),
        couleur: row.querySelector('.v-couleur').value.trim(),
        stock:   parseInt(row.querySelector('.v-stock').value, 10) || 0,
    }));
}

/* ── Modal ── */
let photosASupprimer = new Set();   // identifiants des photos supplémentaires à retirer
const MAX_PHOTOS = 8;

function vignette(src, extra = '') {
    return `<div style="position:relative;width:64px;height:64px;border-radius:8px;overflow:hidden;flex-shrink:0;${extra}">
                <img src="${esc(src)}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">`;
}

function afficherPhotosExistantes(images) {
    document.getElementById('prExtras').innerHTML = (images || []).map(img => {
        const retiree = photosASupprimer.has(img.id);
        return vignette(img.url, retiree ? 'opacity:.35;' : '') + `
                <button type="button" title="${retiree ? 'Annuler le retrait' : 'Retirer cette photo'}"
                        onclick="basculerPhoto(${img.id})"
                        style="position:absolute;top:2px;right:2px;width:20px;height:20px;border-radius:50%;border:none;cursor:pointer;background:rgba(0,0,0,.65);color:#fff;display:flex;align-items:center;justify-content:center;padding:0;">
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>`;
    }).join('');
}

let PHOTOS_EXISTANTES = [];

function basculerPhoto(id) {
    photosASupprimer.has(id) ? photosASupprimer.delete(id) : photosASupprimer.add(id);
    afficherPhotosExistantes(PHOTOS_EXISTANTES);
}

function previewNouvellesPhotos(input) {
    const fichiers = [...(input.files || [])];
    const conservees = PHOTOS_EXISTANTES.filter(i => !photosASupprimer.has(i.id)).length;
    if (conservees + fichiers.length > MAX_PHOTOS) {
        showToast(`Maximum ${MAX_PHOTOS} photos supplémentaires (il en reste ${MAX_PHOTOS - conservees})`, 'error');
        input.value = '';
        document.getElementById('prNouvelles').innerHTML = '';
        return;
    }
    document.getElementById('prNouvelles').innerHTML = fichiers
        .map(f => vignette(URL.createObjectURL(f)) + '</div>').join('');
}

function previewProduitImage(input) {
    const img = document.getElementById('prPreview');
    if (input.files && input.files[0]) {
        img.src = URL.createObjectURL(input.files[0]);
        img.style.display = 'block';
    }
}

function resetProduitForm() {
    ['pr-id', 'pr-nom', 'pr-prix', 'pr-description'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('pr-type').selectedIndex = 0;
    document.getElementById('pr-statut').value = 'actif';
    document.getElementById('pr-ordre').value = 0;
    document.getElementById('pr-image').value = '';
    document.getElementById('prPreview').style.display = 'none';
    document.getElementById('prImageHint').textContent = '';
    document.getElementById('varList').innerHTML = '';
    photosASupprimer = new Set();
    PHOTOS_EXISTANTES = [];
    document.getElementById('prExtras').innerHTML = '';
    document.getElementById('prNouvelles').innerHTML = '';
    document.getElementById('pr-images').value = '';
    document.getElementById('produitModalTitle').innerHTML =
        '<i class="fa-solid fa-shirt" style="color:var(--dy);margin-right:8px;"></i>Nouveau produit';
}

function openProduitModal() {
    resetProduitForm();
    addVariante();
    document.getElementById('produitModal').classList.add('open');
}
function closeProduitModal() {
    document.getElementById('produitModal').classList.remove('open');
}

function editProduit(p) {
    resetProduitForm();
    document.getElementById('pr-id').value          = p.id;
    document.getElementById('pr-nom').value         = p.nom;
    document.getElementById('pr-type').value        = p.type;
    document.getElementById('pr-prix').value        = p.prix;
    document.getElementById('pr-description').value = p.description || '';
    document.getElementById('pr-statut').value      = p.statut;
    document.getElementById('pr-ordre').value       = p.ordre || 0;

    if (p.image_url) {
        const img = document.getElementById('prPreview');
        img.src = p.image_url; img.style.display = 'block';
    }
    document.getElementById('prImageHint').textContent = 'Laisse vide pour garder la photo actuelle.';
    PHOTOS_EXISTANTES = p.images || [];
    afficherPhotosExistantes(PHOTOS_EXISTANTES);

    (p.variantes && p.variantes.length ? p.variantes : [{}]).forEach(v => addVariante(v));

    document.getElementById('produitModalTitle').innerHTML =
        `<i class="fa-solid fa-pen-to-square" style="color:var(--dy);margin-right:8px;"></i>Modifier : ${esc(p.nom)}`;
    document.getElementById('produitModal').classList.add('open');
}

async function saveProduit() {
    const id   = document.getElementById('pr-id').value;
    const nom  = document.getElementById('pr-nom').value.trim();
    const prix = document.getElementById('pr-prix').value;
    const file = document.getElementById('pr-image').files[0];
    const variantes = collectVariantes();

    if (!nom)                 { showToast('Le nom du produit est requis', 'error'); return; }
    if (prix === '' || prix < 0) { showToast('Indique un prix valide', 'error'); return; }
    if (!id && !file)         { showToast('Choisis une photo', 'error'); return; }
    if (!variantes.length)    { showToast('Ajoute au moins une variante', 'error'); return; }

    const fd = new FormData();
    fd.append('nom', nom);
    fd.append('type', document.getElementById('pr-type').value);
    fd.append('prix', prix);
    fd.append('description', document.getElementById('pr-description').value.trim());
    fd.append('statut', document.getElementById('pr-statut').value);
    fd.append('ordre', document.getElementById('pr-ordre').value || 0);
    fd.append('variantes', JSON.stringify(variantes));
    if (file) fd.append('image', file);

    [...document.getElementById('pr-images').files].forEach(f => fd.append('images[]', f));
    fd.append('images_supprimees', JSON.stringify([...photosASupprimer]));

    const btn = document.getElementById('produitSaveBtn');
    btn.disabled = true;

    try {
        const r = await apiFetch(id ? `/api/v1/produits/${id}` : '/api/v1/produits', {
            method: 'POST',   // la mise à jour est aussi en POST (multipart)
            body: fd,
        });
        const d = await r.json().catch(() => ({}));

        if (r.ok) {
            showToast(id ? 'Produit modifié' : 'Produit créé');
            closeProduitModal();
            loadProduits();
        } else {
            const first = d.errors ? Object.values(d.errors)[0][0] : (d.message || 'Erreur');
            showToast(first, 'error');
        }
    } catch (e) {
        showToast('Erreur réseau', 'error');
    } finally {
        btn.disabled = false;
    }
}

loadProduits();
</script>
@endpush

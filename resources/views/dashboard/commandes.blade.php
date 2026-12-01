{{-- ══════════════════════════════════════════
   DASHBOARD — BOUTIQUE : COMMANDES
   Route: GET /dashboard/commandes → DashboardController@commandes
══════════════════════════════════════════ --}}
@extends('layouts.dashboard')
@section('title','Commandes')
@section('page_title','Commandes')
@section('breadcrumb')
<span class="sep">/</span> <span>Boutique</span> <span class="sep">/</span> <span>Commandes</span>
@endsection

@section('topbar_actions')
<button onclick="loadCommandes()" class="btn-d outline">
    <i class="fa-solid fa-rotate"></i> Actualiser
</button>
@endsection

@section('content')

<div class="table-wrap">
    <div class="table-top">
        <div>
            <div class="sec-title">
                <i class="fa-solid fa-bag-shopping" style="color:var(--dv-l);margin-right:6px;"></i>Commandes
            </div>
            <div class="sec-sub" id="cmdCount">— commandes</div>
        </div>
        <div>
            <select id="cmdFiltre" class="f-control" onchange="renderCommandes()" style="min-width:190px;">
                <option value="">Tous les statuts</option>
                @foreach(config('boutique.statuts') as $cle => $libelle)
                    <option value="{{ $cle }}">{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Commande</th>
                <th>Client</th>
                <th>Total</th>
                <th>Statut</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="cmdBody">
            <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-d);">
                <i class="fa-solid fa-spinner fa-spin"></i> Chargement…
            </td></tr>
        </tbody>
    </table>
</div>

{{-- ══ MODAL DÉTAIL COMMANDE ══ --}}
<div class="modal-back" id="cmdModal" onclick="if(event.target===this)closeCmdModal()">
    <div class="modal" style="max-width:640px;">
        <div class="modal-head">
            <div class="modal-title" id="cmdModalTitle">Commande</div>
            <button class="modal-x" onclick="closeCmdModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="modal-body" id="cmdModalBody"></div>

        <div class="modal-foot">
            <button onclick="closeCmdModal()" class="btn-d outline">
                <i class="fa-solid fa-xmark"></i> Fermer
            </button>
            <button onclick="saveStatut()" class="btn-d primary" id="cmdSaveBtn">
                <i class="fa-solid fa-floppy-disk"></i> Enregistrer le statut
            </button>
        </div>
    </div>
</div>

@endsection

@php
    $statutsLabels = config('boutique.statuts');
@endphp
@push('scripts')
<script>
const STATUTS  = @json($statutsLabels);
const COULEURS = {
    en_attente: '#F9A825', payee: '#4CAF50', expediee: '#1976D2',
    livree: '#2E7D32', annulee: '#999999', echouee: '#C62828',
};
const fcfa = n => Number(n || 0).toLocaleString('fr-FR') + ' FCFA';
const dateFr = d => new Date(d).toLocaleString('fr-FR', {
    day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
    timeZone: 'Africa/Porto-Novo',
});
const badge = s => `<span style="font-size:.72rem;font-weight:700;color:${COULEURS[s] || '#999'};">● ${esc(STATUTS[s] || s)}</span>`;

let COMMANDES = [];
let COMMANDE_COURANTE = null;

async function loadCommandes() {
    const r = await apiFetch('/api/v1/commandes', { headers: { Accept: 'application/json' } });
    COMMANDES = await r.json();
    renderCommandes();
}

function renderCommandes() {
    const filtre = document.getElementById('cmdFiltre').value;
    const liste  = filtre ? COMMANDES.filter(c => c.statut === filtre) : COMMANDES;
    const aExpedier = COMMANDES.filter(c => c.statut === 'payee').length;

    document.getElementById('cmdCount').textContent =
        `${liste.length} commande${liste.length > 1 ? 's' : ''}` +
        (aExpedier ? ` · ${aExpedier} payée${aExpedier > 1 ? 's' : ''} à expédier` : '');

    document.getElementById('cmdBody').innerHTML = liste.length ? liste.map(c => `
        <tr>
            <td style="font-family:var(--fm);font-size:.8rem;font-weight:700;">${esc(c.numero)}</td>
            <td>
                <div class="td-name">${esc(c.nom_client)}</div>
                <div class="td-sub">${esc(c.telephone)}</div>
            </td>
            <td style="font-family:var(--fm);font-size:.8rem;">${fcfa(c.total)}</td>
            <td>${badge(c.statut)}</td>
            <td style="font-size:.76rem;">${esc(dateFr(c.created_at))}</td>
            <td>
                <div class="td-actions">
                    <button class="ab ab-edit" title="Voir le détail" onclick="voirCommande(${c.id})">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </td>
        </tr>`).join('') : `<tr><td colspan="6">
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-bag-shopping"></i></div>
            <div class="empty-msg">Aucune commande</div>
        </div></td></tr>`;
}

function lienWhatsApp(tel) {
    let n = String(tel || '').replace(/\D/g, '').replace(/^00/, '');
    if (!n.startsWith('229')) n = '229' + n;
    return 'https://wa.me/' + n;
}

function voirCommande(id) {
    const c = COMMANDES.find(x => x.id === id);
    if (!c) return;
    COMMANDE_COURANTE = c;

    document.getElementById('cmdModalTitle').innerHTML =
        `<i class="fa-solid fa-bag-shopping" style="color:var(--dy);margin-right:8px;"></i>Commande ${esc(c.numero)}`;

    const lignes = (c.lignes || []).map(l => `
        <tr>
            <td>${esc(l.produit_nom)}${l.libelle_variante ? `<div class="td-sub">${esc(l.libelle_variante)}</div>` : ''}</td>
            <td style="text-align:center;">${l.quantite}</td>
            <td style="text-align:right;font-family:var(--fm);font-size:.8rem;">${fcfa(l.prix_unitaire)}</td>
            <td style="text-align:right;font-family:var(--fm);font-size:.8rem;">${fcfa(l.total)}</td>
        </tr>`).join('');

    const options = Object.entries(STATUTS).map(([cle, lib]) =>
        `<option value="${esc(cle)}" ${cle === c.statut ? 'selected' : ''}>${esc(lib)}</option>`).join('');

    document.getElementById('cmdModalBody').innerHTML = `
        <div class="f-group">
            <label class="f-label">Client</label>
            <div style="line-height:1.7;font-size:.88rem;">
                <strong>${esc(c.nom_client)}</strong><br>
                <i class="fa-solid fa-phone" style="width:16px;"></i> ${esc(c.telephone)}
                &nbsp;<a href="${esc(lienWhatsApp(c.telephone))}" target="_blank" rel="noopener noreferrer"
                         style="color:#25D366;font-weight:600;"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a><br>
                <i class="fa-solid fa-envelope" style="width:16px;"></i> ${esc(c.email)}<br>
                <i class="fa-solid fa-location-dot" style="width:16px;"></i> ${esc(c.ville)} — ${esc(c.adresse)}
            </div>
            ${c.note ? `<div class="f-hint" style="margin-top:6px;">Note du client : ${esc(c.note)}</div>` : ''}
        </div>

        <div class="f-group">
            <label class="f-label">Articles commandés</label>
            <div class="table-wrap" style="margin:0;">
                <table>
                    <thead><tr><th>Produit</th><th style="text-align:center;">Qté</th><th style="text-align:right;">Prix</th><th style="text-align:right;">Total</th></tr></thead>
                    <tbody>${lignes}</tbody>
                </table>
            </div>
            <div style="text-align:right;margin-top:10px;font-size:.84rem;line-height:1.7;">
                Sous-total : ${fcfa(c.sous_total)}<br>
                Livraison : ${fcfa(c.frais_livraison)}<br>
                <strong style="font-size:1rem;">Total : ${fcfa(c.total)}</strong>
            </div>
        </div>

        <div class="f-group">
            <label class="f-label">Paiement</label>
            <div style="font-size:.84rem;line-height:1.7;">
                ${badge(c.statut)}
                ${c.paye_le ? `<br>Payée le ${esc(dateFr(c.paye_le))}` : ''}
                ${c.fedapay_transaction_id ? `<br>Transaction FedaPay : <span style="font-family:var(--fm);">${esc(c.fedapay_transaction_id)}</span>` : ''}
            </div>
            ${c.note_interne ? `<div class="f-hint" style="margin-top:6px;color:#C62828;">⚠ ${esc(c.note_interne)}</div>` : ''}
        </div>

        <div class="f-group">
            <label class="f-label">Changer le statut</label>
            <select id="cmdStatut" class="f-control">${options}</select>
            <div class="f-hint">Choisir « Payée » décompte aussi le stock (à utiliser si un paiement est confirmé à la main).</div>
        </div>`;

    document.getElementById('cmdModal').classList.add('open');
}

function closeCmdModal() {
    document.getElementById('cmdModal').classList.remove('open');
}

async function saveStatut() {
    if (!COMMANDE_COURANTE) return;
    const statut = document.getElementById('cmdStatut').value;
    const btn = document.getElementById('cmdSaveBtn');
    btn.disabled = true;

    try {
        const r = await apiFetch(`/api/v1/commandes/${COMMANDE_COURANTE.id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ statut }),
        });
        const d = await r.json().catch(() => ({}));

        if (r.ok) {
            const i = COMMANDES.findIndex(x => x.id === d.id);
            if (i >= 0) COMMANDES[i] = d;
            showToast('Statut mis à jour ✓');
            closeCmdModal();
            renderCommandes();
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

loadCommandes();
</script>
@endpush

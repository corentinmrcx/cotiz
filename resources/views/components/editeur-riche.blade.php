@props(['identifiant', 'modele', 'contenu'])

<div class="editeur" id="{{ $identifiant }}">
    <div class="editeur-outils">
        <button type="button" data-commande="bold" title="Gras"><b>G</b></button>
        <button type="button" data-commande="italic" title="Italique"><i>I</i></button>
        <button type="button" data-commande="underline" title="Souligné"><u>S</u></button>
    </div>
    <div id="{{ $identifiant }}-zone" class="editeur-zone" contenteditable="true" wire:ignore>{!! \App\Services\NettoyeurHtmlMail::enHtml($contenu) !!}</div>
    <textarea id="{{ $identifiant }}-cache" wire:model="{{ $modele }}" hidden style="display: none"></textarea>
</div>
<script>
    (() => {
        const editeur = document.getElementById(@js($identifiant));
        const zone = editeur.querySelector('.editeur-zone');
        const cache = editeur.querySelector('textarea');
        const synchroniser = () => {
            cache.value = zone.innerHTML;
            cache.dispatchEvent(new Event('input', { bubbles: true }));
        };
        zone.addEventListener('input', synchroniser);
        editeur.querySelectorAll('.editeur-outils button').forEach((bouton) => {
            bouton.addEventListener('click', () => {
                zone.focus();
                document.execCommand(bouton.dataset.commande);
                synchroniser();
            });
        });
        synchroniser();
    })();
</script>

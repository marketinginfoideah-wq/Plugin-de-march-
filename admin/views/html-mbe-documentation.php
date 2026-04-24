<div class="wrap mbe-settings-wrap mbe-documentation-wrap">
    <div class="mbe-branding-header">
        <div class="mbe-logo-area">
            <h1><?php esc_html_e( 'Market Behavior Engine – Guide Stratégique', 'market-behavior-engine' ); ?></h1>
            <span class="mbe-version-badge">v<?php echo MBE_VERSION; ?></span>
        </div>
        <p class="mbe-tagline"><?php esc_html_e( 'Transformez votre boutique en véritable marché.', 'market-behavior-engine' ); ?></p>
    </div>

    <div class="mbe-main-content" style="display: flex; gap: 24px; align-items: flex-start; margin-top: 20px;">
        <!-- CONTENU DE LA DOC -->
        <div class="mbe-settings-form-wrapper" style="flex: 1;">
            
            <div class="mbe-settings-card">
                <h2 style="margin-top: 0; color: var(--mbe-dark); border-bottom: 2px solid var(--mbe-primary); padding-bottom: 10px; margin-bottom: 20px;">1. Les Comportements d'Achat (Le "Pourquoi")</h2>
                <p>Avant de configurer le plugin, il faut comprendre les 4 comportements typiques d'un acheteur au marché (comme Dantokpa) :</p>
                <ul style="list-style-type: disc; margin-left: 20px; color: var(--mbe-dark-2); line-height: 1.6;">
                    <li><strong>L'Achat au Budget ("Donne-moi pour 500F de...")</strong> : Le client ne sait pas combien de grammes il veut, il a juste un budget précis en poche.</li>
                    <li><strong>L'Achat Visuel ("Je prends ce tas-là")</strong> : Le client n'achète pas "1 kilo de piment", il achète "le petit tas à 200F" ou "la bassine à 5000F".</li>
                    <li><strong>L'Achat Négocié de Gros ("Si je prends ça, tu me laisses à combien ?")</strong> : Le prix unitaire baisse si on prend une quantité spécifique.</li>
                    <li><strong>L'Achat de Recette ("Je veux faire du Riz au Gras")</strong> : La ménagère vient au marché avec une idée de repas. Elle doit acheter tous les petits éléments sans les chercher un à un.</li>
                </ul>
            </div>

            <div class="mbe-settings-card" style="margin-top: 20px;">
                <h2 style="margin-top: 0; color: var(--mbe-dark); border-bottom: 2px solid var(--mbe-primary); padding-bottom: 10px; margin-bottom: 20px;">2. Les Outils du Plugin (Le "Comment")</h2>
                
                <h3 style="color: var(--mbe-primary-dark);">A. Le Produit "Individuel"</h3>
                <p>Il s'agit d'un produit vendu seul (ex: "Tomate"). Dans WooCommerce, choisissez le type de produit <strong>Market Behavior Engine</strong> pour utiliser :</p>
                
                <table class="widefat striped" style="margin-top: 15px; margin-bottom: 30px;">
                    <thead>
                        <tr>
                            <th style="font-weight:bold; background:var(--mbe-light);">Outil MBE</th>
                            <th style="font-weight:bold; background:var(--mbe-light);">Cas d'usage</th>
                            <th style="font-weight:bold; background:var(--mbe-light);">Configuration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Budget Libre</strong><br><small>(L'Achat au Budget)</small></td>
                            <td>La cliente tape "500" et le système calcule s'il faut lui livrer 1.5 kg.</td>
                            <td>Fixez le prix de base pour l'unité. Le système fera le prorata.</td>
                        </tr>
                        <tr>
                            <td><strong>Variantes de Marché</strong><br><small>(L'Achat Visuel)</small></td>
                            <td>"Je prends le petit tas à 100F ou le panier à 1500F."</td>
                            <td>Créez les contenants (Tas, Bol, Bassine) et fixez leurs prix.</td>
                        </tr>
                        <tr>
                            <td><strong>Paliers Manuels</strong><br><small>(La vente en gros)</small></td>
                            <td>"1 c'est 150F. À partir de 4, c'est 500F."</td>
                            <td>Créez des paliers de quantité avec des tarifs réduits.</td>
                        </tr>
                        <tr>
                            <td><strong>Multiplication classique</strong><br><small>(Traditionnel)</small></td>
                            <td>Achat standard par quantité x prix.</td>
                            <td>Choisissez juste l'unité à afficher (Kg, Litre, etc).</td>
                        </tr>
                    </tbody>
                </table>

                <h3 style="color: var(--mbe-primary-dark);">B. Le Produit "Repas" (La Grande Force)</h3>
                <p>Au lieu de vendre les ingrédients séparés, vous vendez <strong>l'idée du repas complet</strong>.</p>
                <ol style="margin-left: 20px; line-height: 1.6; color: var(--mbe-dark-2);">
                    <li>Créez un produit type <strong>Repas (Combinaison d'ingrédients)</strong> (ex: "Kit Riz au Gras").</li>
                    <li>Dans le tableau, ajoutez : "Huile", "Sel", "Tomate", "Viande".</li>
                    <li>Réglez la quantité nécessaire pour <strong>1 personne</strong>.</li>
                    <li><strong>Le miracle</strong> : Le client choisit "Pour 6 personnes". Le plugin multiplie tout automatiquement et met la liste de courses exacte dans le panier en 1 clic !</li>
                </ol>
                <p>💡 <em>Astuce Pro :</em> À l'intérieur du produit "Repas", vous pouvez appliquer le <strong>Budget Libre</strong> à la Tomate, et la <strong>Multiplication classique</strong> à l'huile pour le même achat.</p>
            </div>

            <div class="mbe-settings-card" style="margin-top: 20px;">
                <h2 style="margin-top: 0; color: var(--mbe-dark); border-bottom: 2px solid var(--mbe-primary); padding-bottom: 10px; margin-bottom: 20px;">3. Cas Concret : Le "Kit Sauce Gombo"</h2>
                <div style="background: var(--mbe-primary-light); padding: 15px; border-left: 4px solid var(--mbe-primary); border-radius: 4px;">
                    <p style="margin-top: 0;"><strong>Situation :</strong> Faciliter la vie d'une maman pressée.</p>
                    <p><strong>Configuration :</strong></p>
                    <ul style="margin-bottom: 0;">
                        <li><strong>Gombo frais :</strong> Cochez "Variantes de marché" (Tas 200F, Tas 500F). Laissez Coché Obligatoire.</li>
                        <li><strong>Huile de palme :</strong> Cochez "Multiplication classique". Laissez Coché Obligatoire.</li>
                        <li><strong>Crabe fumé :</strong> Cochez "Budget libre". <strong>DÉCOCHEZ</strong> Obligatoire (c'est une option luxe).</li>
                    </ul>
                    <p><strong>Résultat :</strong> La cliente peut dire "Je suis 3, on m'enlève le crabe car j'en ai, et on me met exceptionnellement pour 1000F de Gombo". Tout se calcule en temps réel.</p>
                </div>
            </div>

        </div>

        <!-- SIDEBAR -->
        <div class="mbe-author-card" style="width: 320px;">
            <div class="mbe-author-card-header">
                <h3>À propos du Plugin</h3>
            </div>
            <div class="mbe-author-card-body">
                <p><strong>Market Behavior Engine</strong></p>
                <p>Conçu pour adapter le e-commerce aux habitudes financières, sociales et mathématiques des acheteurs de marchés physiques (ex: Dantokpa).</p>
                <hr style="border:0; border-top: 1px solid var(--mbe-border); margin: 15px 0;">
                <p style="text-align: center; color: var(--mbe-gray);">
                    <small>Développement et Conception Stratégique :</small><br>
                    <strong>Donald Lucide</strong><br>
                    <small>Agence IDEAH COMMUNICATION (IDEAH Group)</small>
                </p>
            </div>
        </div>
    </div>
</div>

<style>
/* Ajouts de styles spécifiques pour la doc si besoin */
.mbe-documentation-wrap .mbe-settings-card p {
    font-size: 14px;
}
.mbe-documentation-wrap table.widefat td, .mbe-documentation-wrap table.widefat th {
    padding: 12px 15px !important;
    font-size: 13px;
}
</style>

<?php include_once APPROOT . '/views/crm/blocs/uniformCrmUi.php'; ?>
<?php include APPROOT . '/views/crm/blocs/crmImmeubleLinks.php'; ?>

<div class="section-title crm-section-card p-3 mb-3">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h2><span><i class="fas fa-fw fa-building" style="color: #0A1F44 "></i></span> GESTION DES IMMEUBLES</h2>
        </div>
        <div class="col-md-6 text-right crm-header-actions">
            <button class="btn btn-sm btn-outline-primary crm-btn-icon" id="voirImmeubleBtn">
                <i class="fas fa-eye"></i>Voir l'immeuble
            </button>
        </div>
    </div>
</div>

<div class="card shadow mb-4 col-md-12 crm-section-card immeuble-wrapper">
    <input type="hidden" id="immeubleUrlRoot" value="<?= URLROOT ?>">
    <input type="hidden" id="campagneCbDataJson" value="<?= htmlspecialchars(json_encode($campagneCbData), ENT_QUOTES, 'UTF-8') ?>">
    <div class="card-header bg-secondary text-white crm-card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <h2 class="text-center font-weight-bold mb-0">Immeubles associés</h2>
            <span class="crm-data-badge" id="immeubleLinkedCountBadge">Chargement…</span>
        </div>
    </div>
    <div class="card-body">
        <div id="immeubleFeedback" class="text-center text-muted py-4">
            Chargement des immeubles liés...
        </div>
        <div id="immeubleContent" class="immeuble-content"></div>
    </div>
</div>

<style>
    .immeuble-wrapper {
        border: none;
    }

    .immeuble-content {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .immeuble-card {
        border: 1px solid #e5e7eb;
        border-radius: 1rem;
        overflow: hidden;
        background-color: #ffffff;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
    }

    .immeuble-card-header {
        padding: 1rem 1.25rem;
        background: linear-gradient(135deg, #0A1F44 0%, #214f93 100%);
        color: #ffffff;
        font-weight: 600;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .immeuble-card-body {
        padding: 1.25rem;
    }

    .immeuble-accordion {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .immeuble-section {
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        background-color: #f8fafc;
        box-shadow: inset 0 0 0 1px rgba(10, 31, 68, 0.05);
        overflow: hidden;
    }

    .immeuble-section-title {
        width: 100%;
        background: none;
        border: none;
        padding: 1rem 1.25rem;
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
        color: #0A1F44;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        cursor: pointer;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .immeuble-section-title:focus {
        outline: none;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
    }

    .immeuble-section-title:hover {
        background-color: rgba(10, 31, 68, 0.06);
        color: #0A1F44;
    }

    .immeuble-section-title .title-content {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .immeuble-section-title .toggle-icon {
        color: #1e3a8a;
        transition: transform 0.2s ease;
    }

    .immeuble-section-title.collapsed .toggle-icon {
        transform: rotate(0deg);
    }

    .immeuble-section-title:not(.collapsed) .toggle-icon {
        transform: rotate(180deg);
    }

    .immeuble-section-body {
        max-height: 0;
        overflow: hidden;
        padding: 0 1.25rem;
        transition: max-height 0.25s ease, padding 0.25s ease;
    }

    .immeuble-section-body.expanded {
        padding: 0.75rem 1.25rem 1.25rem;
    }

    .immeuble-field {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 0.4rem 0;
        border-bottom: 1px dashed #e2e8f0;
        gap: 0.75rem;
    }

    .immeuble-field:last-child {
        border-bottom: none;
    }

    .immeuble-field-label {
        font-weight: 600;
        color: #475569;
        flex: 0 0 55%;
    }

    .immeuble-field-value {
        flex: 1;
        text-align: right;
        color: #1f2937;
        word-break: break-word;
    }

    @media (max-width: 992px) {
        .immeuble-field {
            flex-direction: column;
            align-items: flex-start;
        }

        .immeuble-field-label,
        .immeuble-field-value {
            flex: 1 1 auto;
            text-align: left;
        }
    }

    .immeuble-wrapper {
        border: none;
    }

    .immeuble-card-header .badge {
        font-size: 0.78rem;
        font-weight: 700;
    }

    .immeuble-section-title {
        color: #0A1F44;
        font-weight: 700;
    }

    .immeuble-section-title .toggle-icon {
        color: #0A1F44;
    }

    .immeuble-field-label {
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .immeuble-field-value {
        color: #0f172a;
        font-weight: 600;
    }

</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const urlRootInput = document.getElementById('immeubleUrlRoot');
        const feedbackEl = document.getElementById('immeubleFeedback');
        const contentEl = document.getElementById('immeubleContent');
        const voirImmeubleBtn = document.getElementById('voirImmeubleBtn');
        const immeubleLinkedCountBadge = document.getElementById('immeubleLinkedCountBadge');
        
        // Variable pour stocker l'ID de l'immeuble
        let currentImmeubleId = null;

        if (!urlRootInput || !feedbackEl || !contentEl) {
            return;
        }
        
        // Gestionnaire de clic pour le bouton "Voir l'immeuble"
        if (voirImmeubleBtn) {
            voirImmeubleBtn.addEventListener('click', function() {
                if (currentImmeubleId) {
                    window.location.href = urlRootInput.value + '/CampagneCb/detailImmeuble/' + currentImmeubleId;
                } else {
                    alert('Aucun immeuble sélectionné ou ID non disponible.');
                }
            });
        }

        function parseContextIdentifier() {
            const pathParts = window.location.pathname.split('/').filter(Boolean);
            if (pathParts.length === 0) {
                return null;
            }

            const lowerParts = pathParts.map(part => part.toLowerCase());
            let key = null;

            if (lowerParts.includes('company')) {
                const idx = lowerParts.indexOf('company');
                const candidate = pathParts[idx + 1];
                if (candidate) {
                    key = {
                        param: 'idCompanyGroup',
                        value: candidate
                    };
                }
            } else if (lowerParts.includes('contact')) {
                const idx = lowerParts.indexOf('contact');
                const candidate = pathParts[idx + 1];
                if (candidate) {
                    key = {
                        param: 'idContactGroup',
                        value: candidate
                    };
                }
            }

            return key;
        }

        function formatValue(rawValue) {
            if (rawValue === null || rawValue === undefined || rawValue === '') {
                return '—';
            }

            if (typeof rawValue === 'number') {
                return new Intl.NumberFormat('fr-FR').format(rawValue);
            }

            const value = String(rawValue).trim();
            if (value === '') {
                return '—';
            }

            return value;
        }

        function buildFieldRow(label, value) {
            const row = document.createElement('div');
            row.className = 'immeuble-field';

            const labelEl = document.createElement('div');
            labelEl.className = 'immeuble-field-label';
            labelEl.textContent = label;

            const valueEl = document.createElement('div');
            valueEl.className = 'immeuble-field-value';
            valueEl.textContent = formatValue(value);

            row.appendChild(labelEl);
            row.appendChild(valueEl);

            return row;
        }

        function buildSection(title, iconClass, fields, isInitiallyOpen = false) {
            const section = document.createElement('div');
            section.className = 'immeuble-section';

            const titleEl = document.createElement('button');
            titleEl.className = 'immeuble-section-title';
            titleEl.type = 'button';

            const titleContent = document.createElement('div');
            titleContent.className = 'title-content';
            const icon = document.createElement('i');
            icon.className = `fas ${iconClass}`;
            titleContent.appendChild(icon);

            const text = document.createElement('span');
            text.textContent = title;
            titleContent.appendChild(text);

            titleEl.appendChild(titleContent);

            const toggleIcon = document.createElement('i');
            toggleIcon.className = 'fas fa-chevron-down toggle-icon';
            titleEl.appendChild(toggleIcon);

            const body = document.createElement('div');
            body.className = 'immeuble-section-body';

            fields.forEach(field => {
                body.appendChild(buildFieldRow(field.label, field.value));
            });

            const setExpandedState = expanded => {
                if (expanded) {
                    titleEl.classList.remove('collapsed');
                    body.classList.add('expanded');
                    body.style.maxHeight = `${body.scrollHeight}px`;
                    requestAnimationFrame(() => {
                        if (!titleEl.classList.contains('collapsed')) {
                            body.style.maxHeight = 'none';
                        }
                    });
                } else {
                    titleEl.classList.add('collapsed');
                    body.classList.remove('expanded');
                    const currentHeight = body.scrollHeight;
                    body.style.maxHeight = `${currentHeight}px`;
                    requestAnimationFrame(() => {
                        body.style.maxHeight = '0';
                    });
                }
            };

            titleEl.addEventListener('click', () => {
                const willExpand = titleEl.classList.contains('collapsed');
                setExpandedState(willExpand);
            });

            section.appendChild(titleEl);
            section.appendChild(body);
            setExpandedState(isInitiallyOpen);

            return section;
        }

        function buildImmeubleCard(immeuble, index) {
            const card = document.createElement('div');
            card.className = 'immeuble-card';

            const header = document.createElement('div');
            header.className = 'immeuble-card-header';
            
            const headerLeft = document.createElement('div');
            headerLeft.className = 'd-flex align-items-center gap-2';
            headerLeft.innerHTML = `<span>Immeuble ${index + 1}</span>`;
            
            if (immeuble.liaison?.liaison) {
                const badge = document.createElement('span');
                badge.className = 'badge badge-light text-uppercase ml-2';
                badge.textContent = formatValue(immeuble.liaison.liaison);
                headerLeft.appendChild(badge);
            }
            
            header.appendChild(headerLeft);
            
            // Ajouter un bouton "Voir" sur chaque carte si l'ID existe
            if (immeuble.liaison?.idImmeubleF) {
                const voirBtn = document.createElement('button');
                voirBtn.className = 'btn btn-sm btn-light crm-btn-icon';
                voirBtn.innerHTML = '<i class="fas fa-eye mr-1"></i> Voir';
                voirBtn.addEventListener('click', function() {
                    window.location.href = urlRootInput.value + '/CampagneCb/detailImmeuble/' + immeuble.liaison.idImmeubleF;
                });
                header.appendChild(voirBtn);
            }

            const body = document.createElement('div');
            body.className = 'immeuble-card-body';

            const accordion = document.createElement('div');
            accordion.className = 'immeuble-accordion';

            const sectionDefinitions = [{
                title: 'Référentiel immeuble',
                icon: 'fa-building',
                fields: [{
                    label: 'Numéro immeuble',
                    value: immeuble.referentiel?.numero
                }, {
                    label: 'Adresse',
                    value: immeuble.referentiel?.adresse
                },
                {
                    label: 'Ville',
                    value: immeuble.referentiel?.ville
                },
                {
                    label: 'Code postal',
                    value: immeuble.referentiel?.codePostal
                },
                {
                    label: 'Nombre de lots',
                    value: immeuble.referentiel?.nombreLot === 'valeur'
                        ? immeuble.referentiel?.nbrLotPrincip
                        : immeuble.referentiel?.nombreLot
                },
                {
                    label: 'Nombre de copropriétaires',
                    value: immeuble.referentiel?.NombreCopro === 'valeur'
                        ? immeuble.referentiel?.nbrCopro
                        : immeuble.referentiel?.NombreCopro
                },
                ]
            },
            {
                title: 'Assemblée générale',
                icon: 'fa-calendar-alt',
                fields: (() => {
                    const dateDernierAG = immeuble.questionnaire?.dateDernierAG;
                    const fields = [];

                    if (dateDernierAG) {
                        fields.push({
                            label: 'Date dernier AG',
                            value: dateDernierAG
                        });
                    } else {
                        fields.push({
                            label: 'Intervalle 1 dernier AG',
                            value: immeuble.questionnaire?.intervalle1dateDernierAG
                        }, {
                            label: 'Intervalle 2 dernier AG',
                            value: immeuble.questionnaire?.intervalle2dateDernierAG
                        });
                    }

                    return fields;
                })().concat([{
                    label: 'Compte rendu dernier AG',
                    value: immeuble.questionnaire?.repDernierAG
                }, {
                    label: 'Confirmation prochain AG',
                    value: immeuble.questionnaire?.dateProchainAG
                }, {
                    label: 'Date prochain AG',
                    value: immeuble.questionnaire?.dateReelleProchainAG
                }])
            },
            {
                title: 'Finances & budgets',
                icon: 'fa-piggy-bank',
                fields: [{
                    label: 'Budget prévisionnel N-1',
                    value: immeuble.finances?.montantBudPrevAnDerniere === 'montant'
                        ? immeuble.finances?.montantBudPrevAnDerniereVal
                        : immeuble.finances?.montantBudPrevAnDerniere
                }, {
                    label: 'Budget prévisionnel N+1',
                    value: immeuble.finances?.montantBudPrevAnneProchaine === 'montant'
                        ? immeuble.finances?.montantBudPrevAnneProchaineVal
                        : immeuble.finances?.montantBudPrevAnneProchaine
                }, {
                    label: 'Impayés de charges',
                    value: immeuble.finances?.impayeCharge === 'oui'
                        ? immeuble.finances?.mntImpayeCopro
                        : immeuble.finances?.impayeCharge
                }, {
                    label: 'Présence de dettes',
                    value: immeuble.finances?.existDette
                }, {
                    label: 'Dette copropriété',
                    value: immeuble.finances?.detteCopro === 'oui'
                        ? immeuble.finances?.mntdetteCopro
                        : immeuble.finances?.detteCopro
                }, {
                    label: 'Prime annuelle',
                    value: immeuble.finances?.primeAnnuelle === 'oui'
                        ? immeuble.finances?.montantPrimeAn
                        : immeuble.finances?.primeAnnuelle
                }]
            },
            {
                title: 'Assurance',
                icon: 'fa-shield-alt',
                fields: () => {
                    const fields = [{
                        label: 'Assurance copropriété',
                        value: immeuble.assurance?.assuranceCopro
                    }];

                    if ((immeuble.assurance?.assuranceCopro ?? '').toString().toLowerCase() === 'oui') {
                        fields.push({
                            label: 'Nom compagnie assurance',
                            value: immeuble.assurance?.compagnie?.name
                        }, {
                            label: 'Commentaire compagnie assurance',
                            value: immeuble.assurance?.compagnie?.commentaire
                        }, {
                            label: 'Siret compagnie assurance',
                            value: immeuble.assurance?.compagnie?.numeroSiret
                        }, {
                            label: 'Email compagnie assurance',
                            value: immeuble.assurance?.compagnie?.email
                        }, {
                            label: 'Phone compagnie assurance',
                            value: immeuble.assurance?.compagnie?.businessPhone
                        });
                    }

                    return fields;
                }
            },

            {
                title: 'Travaux',
                icon: 'fa-tools',
                fields: [{
                    label: 'Problèmes',
                    value: immeuble.travaux?.problemes
                }, {
                    label: 'Autre problème',
                    value: immeuble.travaux?.autreProbleme
                }, {
                    label: 'Nouveau syndic question',
                    value: immeuble.travaux?.nouveauSyndicQuestion
                }, {
                    label: 'Architecte missionné',
                    value: immeuble.travaux?.architecteMissionQuestion
                }, {
                    label: 'Vote des travaux',
                    value: immeuble.travaux?.voteTravaux
                }, {
                    label: 'Nature des travaux',
                    value: immeuble.travaux?.natureTravaux
                }, {
                    label: 'Autres travaux',
                    value: immeuble.travaux?.autresTravaux
                }, {
                    label: 'Assurance copropriété',
                    value: immeuble.travaux?.assuranceCopro
                }, {
                    label: 'Nom architecte',
                    value: immeuble.travaux?.nomArchitecte
                }]
            },
            {
                title: 'Entretien',
                icon: 'fa-broom',
                fields: () => {
                    const fields = [{
                        label: 'Entretien immeuble',
                        value: immeuble.travaux?.entretienImmeuble
                    }];

                    const entretienValue = (immeuble.travaux?.entretienImmeuble ?? '').toString().toLowerCase();
                    if (entretienValue === 'oui') {

                        if (immeuble.societeEntretien) {
                            fields.push({
                                label: 'Nom société entretien',
                                value: immeuble.societeEntretien?.name
                            }, {
                                label: 'Commentaire société entretien',
                                value: immeuble.societeEntretien?.commentaire
                            },
                                {
                                    label: 'Coût entretien',
                                    value: immeuble.finances?.coutEntretien === 'oui'
                                        ? immeuble.finances?.montantCoutEntretien
                                        : immeuble.finances?.coutEntretien
                                },
                                {
                                    label: 'Satisfaction entretien',
                                    value: immeuble.finances?.satisfactionEntretienPro
                                },
                                {
                                    label: 'Siret société entretien',
                                    value: immeuble.societeEntretien?.numeroSiret
                                }, {
                                label: 'Email société entretien',
                                value: immeuble.societeEntretien?.email
                            }, {
                                label: 'Fax société entretien',
                                value: immeuble.societeEntretien?.businessPhone
                            });
                        }
                    }

                    return fields;
                }
            },

            {
                title: 'Conseil syndical',
                icon: 'fa-users',
                fields: [{
                    label: 'Membre CS',
                    value: immeuble.conseilSyndical?.estMembreCS
                }, {
                    label: 'Président CS',
                    value: immeuble.conseilSyndical?.estPresiCS
                },
                {
                    label: 'Connais coordonnées président CS',
                    value: immeuble.conseilSyndical?.connaisCoorPresi
                }, {
                    label: 'Nom président CS',
                    value: immeuble.conseilSyndical?.nomPresiCS
                },
                ]
            }];

            sectionDefinitions.forEach((definition, sectionIndex) => {
                const section = buildSection(
                    definition.title,
                    definition.icon,
                    typeof definition.fields === 'function' ? definition.fields() : definition.fields,
                    sectionIndex === 0
                );
                accordion.appendChild(section);
            });

            body.appendChild(accordion);

            card.appendChild(header);
            card.appendChild(body);

            return card;
        }


        const campagneCbDataInput = document.getElementById('campagneCbDataJson');
        let campagneCbData = [];
        
        if (campagneCbDataInput && campagneCbDataInput.value) {
            try {
                campagneCbData = JSON.parse(campagneCbDataInput.value);
            } catch (e) {
                console.error('Erreur lors du parsing des données campagne:', e);
            }
        }

        function processImmeubleData(data) {
            feedbackEl.remove();

            if (!Array.isArray(data) || data.length === 0) {
                const emptyState = document.createElement('div');
                emptyState.className = 'alert alert-light text-center m-0 crm-empty-state';
                emptyState.textContent = 'Aucun immeuble associé trouvé pour cette fiche.';
                contentEl.appendChild(emptyState);
                if (immeubleLinkedCountBadge) {
                    immeubleLinkedCountBadge.textContent = '0 immeuble';
                }
                return;
            }

            const immeubleMap = new Map();
            data.forEach(item => {
                    const numeroImmeuble = item.numeroCompanyImmeuble ?? item.numeroContactImmeuble;
                    const key =
                        item.idImmeubleF ??
                        numeroImmeuble ??
                        (item.immeubleAdresse ? `${item.immeubleAdresse}-${item.immeubleCodePostal}-${item.immeubleVille}` : null);

                    const mapKey = key ?? `immeuble-${immeubleMap.size}`;

                    if (!immeubleMap.has(mapKey)) {
                        immeubleMap.set(mapKey, {
                            liaison: {
                                idCompanyImmeuble: item.idCompanyImmeuble,
                                idContactImmeuble: item.idContactImmeuble,
                                numeroCompanyImmeuble: item.numeroCompanyImmeuble,
                                numeroContactImmeuble: item.numeroContactImmeuble,
                                idImmeubleF: item.idImmeubleF,
                                liaison: item.liaison
                            },
                            referentiel: {
                                numero: item.immeubleNumero,
                                adresse: item.immeubleAdresse,
                                codePostal: item.immeubleCodePostal,
                                ville: item.immeubleVille,
                                nbrLotPrincip: item.nbrLotPrincip,
                                nombreLot: item.nombreLot,
                                NombreCopro: item.NombreCopro,
                                nbrCopro: item.nbrCopro
                            },
                            questionnaire: {
                                adresse: item.adresseImmeuble,
                                codePostal: item.cpImmeuble,
                                ville: item.villeImmeuble,
                                dateDernierAG: item.dateDernierAG,
                                intervalle1dateDernierAG: item.intervalle1dateDernierAG,
                                intervalle2dateDernierAG: item.intervalle2dateDernierAG,
                                repDernierAG: item.repDernierAG,
                                dateProchainAG: item.dateProchainAG,
                                dateReelleProchainAG: item.dateReelleProchainAG
                            },
                            finances: {
                                montantBudPrevAnDerniere: item.montantBudPrevAnDerniere,
                                montantBudPrevAnDerniereVal: item.montantBudPrevAnDerniereVal,
                                montantBudPrevAnneProchaine: item.montantBudPrevAnneProchaine,
                                montantBudPrevAnneProchaineVal: item.montantBudPrevAnneProchaineVal,
                                impayeCharge: item.impayeCharge,
                                impayeChargeCopro: item.impayeChargeCopro,
                                mntImpayeCopro: item.mntImpayeCopro,
                                existDette: item.existDette,
                                detteCopro: item.detteCopro,
                                mntdetteCopro: item.mntdetteCopro,
                                coutEntretien: item.coutEntretien,
                                satisfactionEntretienPro: item.satisfactionEntretienPro,
                                montantCoutEntretien: item.montantCoutEntretien,
                                primeAnnuelle: item.primeAnnuelle,
                                montantPrimeAn: item.montantPrimeAn
                            },
                            travaux: {
                                problemeIdentifie: item.problemeIdentifie,
                                problemes: item.problemes,
                                autreProbleme: item.autreProbleme,
                                nouveauSyndicQuestion: item.nouveauSyndicQuestion,
                                architecteMissionQuestion: item.architecteMissionQuestion,
                                voteTravaux: item.voteTravaux,
                                natureTravaux: item.natureTravaux,
                                autresTravaux: item.autresTravaux,
                                assuranceCopro: item.assuranceCopro,
                                entretienImmeuble: item.entretienImmeuble,
                                quiEntretien: item.quiEntretien,
                                commentaireEntretien: item.commentaireEntretien,
                                nomCamapnyEntretien: item.nomCamapnyEntretien,
                                siretCamapnyEntretien: item.siretCamapnyEntretien,
                                phoneCamapnyEntretien: item.phoneCamapnyEntretien,
                                emailCamapnyEntretien: item.emailCamapnyEntretien,
                                idSocieteEntretien: item.idSocieteEntretien,
                                idGesImmeubleF: item.idGesImmeubleF,
                                nomGesImmeuble: item.nomGesImmeuble,
                                idArchitecteF: item.idArchitecteF,
                                nomArchitecte: item.nomArchitecte,
                                autreGerantImmeuble: item.autreGerantImmeuble
                            },
                            conseilSyndical: {
                                estMembreCS: item.estMembreCS,
                                estPresiCS: item.estPresiCS,
                                connaisCoorPresi: item.connaisCoorPresi,
                                nomPresiCS: item.nomPresiCS,
                                idPresidentCS: item.idPresidentCS
                            },
                            assurance: {
                                assuranceCopro: item.assuranceCopro,
                                compagnie: item.compagnie
                            },
                            societeEntretien: item.societeEntretien
                        });
                    }
                });

            const immeubles = Array.from(immeubleMap.values());
            if (immeubles.length === 0) {
                const emptyState = document.createElement('div');
                emptyState.className = 'alert alert-light text-center m-0';
                emptyState.textContent = 'Aucun immeuble associé trouvé pour cette fiche.';
                contentEl.appendChild(emptyState);
                return;
            }

            immeubles.forEach((imm, index) => {
                contentEl.appendChild(buildImmeubleCard(imm, index));
            });

            if (immeubleLinkedCountBadge) {
                immeubleLinkedCountBadge.textContent = immeubles.length + (immeubles.length > 1 ? ' immeubles' : ' immeuble');
            }
            
            if (immeubles.length > 0 && immeubles[0].liaison && immeubles[0].liaison.idImmeubleF) {
                currentImmeubleId = immeubles[0].liaison.idImmeubleF;
            }
        }

        if (Array.isArray(campagneCbData) && campagneCbData.length > 0) {
            processImmeubleData(campagneCbData);
        } else {
            const contextKey = parseContextIdentifier();
            if (!contextKey) {
                feedbackEl.textContent = "Impossible de déterminer l'identifiant dans l'URL.";
                feedbackEl.classList.replace('text-muted', 'text-danger');
                return;
            }

            const url = `<?= URLROOT ?>/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getDataCampagneCb&${contextKey.param}=${encodeURIComponent(contextKey.value)}`;
            $.ajax({
                url: url,
                method: 'GET',
                dataType: 'json',
                success: processImmeubleData,
                error: function (jqXHR, textStatus, errorThrown) {
                    const message = errorThrown || textStatus || (jqXHR ? `Erreur ${jqXHR.status}` : 'Erreur inconnue');
                    feedbackEl.textContent = `Une erreur est survenue lors du chargement : ${message}`;
                    feedbackEl.classList.replace('text-muted', 'text-danger');
                }
            });
        }
    });
</script>
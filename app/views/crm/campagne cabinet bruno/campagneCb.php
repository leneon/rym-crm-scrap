<div class="card shadow mb-4 col-md-12 campagne-cb-wrapper">
    <input type="hidden" id="campagneCbUrlRoot" value="<?= URLROOT ?>">
    <input type="hidden" id="campagneCbDataJson"
        value="<?= htmlspecialchars(json_encode($campagneCbData), ENT_QUOTES, 'UTF-8') ?>">
    <div class="card-header bg-secondary text-white">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Campagne Cabinet Bruno</h2>
            <button class="btn btn-sm btn-primary" id="voirScriptBtn">Voir le script</button>
        </div>
    </div>

    <div class="card-body">
        <div id="campagneCbFeedback" class="text-center text-muted py-4">
            Chargement des informations de campagne...
        </div>
        <div id="campagneCbContent" class="campagne-cb-content"></div>
    </div>
</div>

<style>
    .campagne-cb-wrapper {
        border: none;
    }

    .campagne-cb-content {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .campagne-card {
        border: 1px solid #e5e7eb;
        border-radius: 0.65rem;
        overflow: hidden;
        background-color: #ffffff;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.04);
    }

    .campagne-card-header {
        padding: 1rem 1.25rem;
        background: linear-gradient(90deg, #1d4ed8 0%, #3b82f6 100%);
        color: #ffffff;
        font-weight: 600;
    }

    .campagne-card-body {
        padding: 1.25rem;
    }

    .campagne-accordion {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .campagne-section {
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        background-color: #f8fafc;
        box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.08);
        overflow: hidden;
    }

    .campagne-section-title {
        width: 100%;
        background: none;
        border: none;
        padding: 1rem 1.25rem;
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
        color: #1d4ed8;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        cursor: pointer;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .campagne-section-title:focus {
        outline: none;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
    }

    .campagne-section-title:hover {
        background-color: rgba(59, 130, 246, 0.08);
        color: #1e40af;
    }

    .campagne-section-title .title-content {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .campagne-section-title .toggle-icon {
        color: #1e3a8a;
        transition: transform 0.2s ease;
    }

    .campagne-section-title.collapsed .toggle-icon {
        transform: rotate(0deg);
    }

    .campagne-section-title:not(.collapsed) .toggle-icon {
        transform: rotate(180deg);
    }

    .campagne-section-body {
        max-height: 0;
        overflow: hidden;
        padding: 0 1.25rem;
        transition: max-height 0.25s ease, padding 0.25s ease;
    }

    .campagne-section-body.expanded {
        padding: 0.75rem 1.25rem 1.25rem;
    }

    .campagne-section-body .campagne-subheading {
        margin-top: 1rem;
        margin-bottom: 0.25rem;
        font-size: 0.95rem;
        font-weight: 600;
        color: #1f2937;
    }

    .campagne-subaccordion {
        margin-top: 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .campagne-subaccordion .campagne-subsection {
        border: 1px solid #e2e8f0;
        border-radius: 0.65rem;
        background-color: #ffffff;
        box-shadow: inset 0 0 0 1px rgba(148, 163, 184, 0.22);
        overflow: hidden;
    }

    .campagne-subsection-title {
        width: 100%;
        background: none;
        border: none;
        padding: 0.75rem 1rem;
        margin: 0;
        font-size: 0.95rem;
        font-weight: 600;
        color: #1f2937;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        cursor: pointer;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .campagne-subsection-title:focus {
        outline: none;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
    }

    .campagne-subsection-title:hover {
        background-color: rgba(148, 163, 184, 0.12);
        color: #1e40af;
    }

    .campagne-subsection-title .title-content {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .campagne-subsection-title .toggle-icon {
        color: #1e3a8a;
        transition: transform 0.2s ease;
    }

    .campagne-subsection-title.collapsed .toggle-icon {
        transform: rotate(0deg);
    }

    .campagne-subsection-title:not(.collapsed) .toggle-icon {
        transform: rotate(180deg);
    }

    .campagne-subsection-body {
        max-height: 0;
        overflow: hidden;
        padding: 0 1rem;
        transition: max-height 0.25s ease, padding 0.25s ease;
    }

    .campagne-subsection-body.expanded {
        padding: 0.5rem 1rem 1rem;
    }

    .campagne-subempty {
        padding: 0.75rem 1rem;
        border-radius: 0.5rem;
        border: 1px dashed #cbd5f5;
        background-color: #f8fafc;
        color: #64748b;
        font-style: italic;
    }

    .campagne-field {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 0.4rem 0;
        border-bottom: 1px dashed #e2e8f0;
        gap: 0.75rem;
    }

    .campagne-field:last-child {
        border-bottom: none;
    }

    .campagne-field-label {
        font-weight: 600;
        color: #475569;
        flex: 0 0 55%;
    }

    .campagne-field-value {
        flex: 1;
        text-align: right;
        color: #1f2937;
        word-break: break-word;
    }

    @media (max-width: 992px) {
        .campagne-field {
            flex-direction: column;
            align-items: flex-start;
        }

        .campagne-field-label,
        .campagne-field-value {
            flex: 1 1 auto;
            text-align: left;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const urlRootInput = document.getElementById('campagneCbUrlRoot');
        const feedbackEl = document.getElementById('campagneCbFeedback');
        const counterEl = document.getElementById('campagneCbCounter');
        const contentEl = document.getElementById('campagneCbContent');

        if (!urlRootInput) {
            return;
        }

        const fieldLabels = {
            auteur: 'Auteur',
            noteTextCampagne: 'Note',
            estDisponible: 'Disponible',
            souhaiteRappel: 'Rappel personnel programmé',
            dateRappel: 'Date rappel',
            dateRV: 'Date rendez-vous',
            heureRV: 'Heure rendez-vous',
            isCopro: 'Est une copropriété',
            statutProspect: 'Statut prospect',
            autreStatutProspect: 'Autre statut prospect',
            bienLocVente: 'Biens (loc/vente)',
            bienActuelLocation: 'Biens actuellement loués',
            bienActuelVente: 'Biens actuellement en vente',
            siProjetLocation: 'Projet location',
            sessionQuestion: 'Question session',
            commentairesGen: 'Commentaires généraux',
            recevoirMandatVente: 'Mandat de vente souhaité',
            satisfactionGerebienVente: 'Satisfaction gestion vente',
            gereCopropriete: 'Gestion copropriété',
            biensLocation: 'Biens location (détail)',
            biensVente: 'Biens vente (détail)',
            bienLocation: 'Possède des biens à louer',
            gerebienLocation: 'Gestion des biens en location',
            satisfactionGerebienLocation: 'Satisfaction gestion location',
            recevoirMandatLocation: 'Mandat de location souhaité',
            gerebienVente: 'Gestion des biens en vente',
            dateEnvoiDocumentation: 'Date envoi documentation',
            idAuteurEnvoiDocumentation: 'ID auteur documentation',
            envoiDocumentation: 'Documentation envoyée',
            quiGereLot: 'Gestionnaire des lots',
            autreGerantLot: 'Autre gestionnaire lots',
            idSyndicCopro: 'ID syndic copro',
            localisation: 'Localisation',
            estVide: 'Bien vacant',
            gerePar: 'Géré par',
            satisfactionGestion: 'Satisfaction gestion',
            souhaiteMandat: 'Souhaite un mandat',
            typeBien: 'Type de bien',
            idBienVente: 'ID bien vente',
            idBien: 'ID bien',
            idQuestCampagneF: 'ID campagne rattachée',
            dateCreation: 'Date de création',
            dateEdition: 'Date d\'édition',
            nouveauSyndicQuestion: 'Copropriétaire chaud',
            intentionPresence: 'Intention de présence',
            dateConvenue: 'Date convenue'
        };

        const fieldGroups = [{
                title: 'Informations générales',
                icon: 'fa-info-circle',
                fields: ['auteur', 'noteTextCampagne', 'estDisponible', 'souhaiteRappel', 'dateRappel',
                    'nouveauSyndicQuestion', 'intentionPresence', 'dateConvenue', 'dateRV', 'heureRV',
                    'statutProspect', 'autreStatutProspect', 'gereCopropriete', 'isCopro'
                ]
            },
            {
                title: 'Biens & mandats',
                icon: 'fa-home',
                fields: ['bienLocVente', 'bienActuelLocation', 'bienActuelVente', 'siProjetLocation',
                    'bienLocation', 'gerebienLocation', 'satisfactionGerebienLocation',
                    'recevoirMandatLocation', 'gerebienVente', 'satisfactionGerebienVente',
                    'recevoirMandatVente', 'biensLocation', 'biensVente', 'quiGereLot'
                ],
                accordionSections: [{
                    title: 'Informations détaillées',
                    icon: 'fa-layer-group',
                    fields: ['bienLocVente', 'bienActuelLocation', 'bienActuelVente',
                        'siProjetLocation', 'bienLocation', 'gerebienLocation',
                        'satisfactionGerebienLocation', 'recevoirMandatLocation', 'gerebienVente',
                        'satisfactionGerebienVente', 'recevoirMandatVente', 'biensLocation',
                        'biensVente', 'quiGereLot'
                    ]
                }],
                includeBiens: true
            },
            {
                title: 'Suivi & communication',
                icon: 'fa-clipboard-list',
                fields: ['commentairesGen', 'dateEnvoiDocumentation', 'idAuteurEnvoiDocumentation',
                    'envoiDocumentation', 'sessionQuestion'
                ]
            }
        ];

        const bienFieldOrder = ['idBienVente', 'idBien', 'typeBien', 'localisation', 'estVide', 'gerePar',
            'satisfactionGestion', 'souhaiteMandat'
        ];
        const bienExcludedFields = new Set(['idBienLocation', 'dateCreation', 'dateEdition']);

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

        function formatValue(rawValue, field, context = null) {
            if (field === 'quiGereLot' && rawValue !== null && rawValue !== undefined) {
                const normalized = typeof rawValue === 'string' ? rawValue.trim() : rawValue;
                if (typeof normalized === 'string' && normalized.toLowerCase() === 'autres') {
                    const alternateValue = context && typeof context === 'object' && Object.prototype.hasOwnProperty
                        .call(context, 'autreGerantLot') ? context.autreGerantLot : null;
                    return formatValue(alternateValue, 'autreGerantLot', context);
                }
            }

            if (rawValue === null || rawValue === undefined || rawValue === '') {
                return '—';
            }

            if (typeof rawValue === 'number') {
                if (field === 'envoiDocumentation') {
                    return rawValue === 1 ? 'Oui' : 'Non';
                }
                return new Intl.NumberFormat('fr-FR').format(rawValue);
            }

            const value = String(rawValue).trim();
            if (value === '') {
                return '—';
            }

            if (field === 'envoiDocumentation') {
                if (value === '1') {
                    return 'Oui';
                }
                if (value === '0') {
                    return 'Non';
                }
            }

            const lower = value.toLowerCase();
            if (lower === 'oui' || lower === 'non') {
                return lower.charAt(0).toUpperCase() + lower.slice(1);
            }

            const isoDateTimeRegex = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/;
            if (isoDateTimeRegex.test(value)) {
                const [datePart, timePart] = value.split(' ');
                const [year, month, day] = datePart.split('-');
                const [hour, minute] = timePart.split(':');
                return `${day}/${month}/${year} ${hour}h${minute}`;
            }

            const isoDateRegex = /^\d{4}-\d{2}-\d{2}$/;
            if (isoDateRegex.test(value)) {
                const parsedDate = new Date(value);
                if (!Number.isNaN(parsedDate.getTime())) {
                    return parsedDate.toLocaleDateString('fr-FR', {
                        weekday: undefined,
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    });
                }
            }

            const numericRegex = /^\d+(\.\d+)?$/;
            if (numericRegex.test(value)) {
                return new Intl.NumberFormat('fr-FR', {
                    maximumFractionDigits: 2
                }).format(Number(value));
            }

            return value;
        }

        function buildFieldRow(fieldKey, fieldValue, context = null) {
            const row = document.createElement('div');
            row.className = 'campagne-field';

            const labelEl = document.createElement('div');
            labelEl.className = 'campagne-field-label';
            labelEl.textContent = fieldLabels[fieldKey] || fieldKey;

            const valueEl = document.createElement('div');
            valueEl.className = 'campagne-field-value';
            valueEl.textContent = formatValue(fieldValue, fieldKey, context);

            row.appendChild(labelEl);
            row.appendChild(valueEl);

            return row;
        }

        function buildBiensAccordion(biens) {
            const container = document.createElement('div');
            container.className = 'campagne-subaccordion';

            const heading = document.createElement('div');
            heading.className = 'campagne-subheading';
            // heading.textContent = 'Biens rattachés';
            container.appendChild(heading);

            if (!Array.isArray(biens) || biens.length === 0) {
                const emptyState = document.createElement('div');
                emptyState.className = 'campagne-subempty';
                emptyState.textContent = 'Aucun bien renseigné pour cette campagne.';
                container.appendChild(emptyState);
                return container;
            }

            biens.forEach((bien, index) => {
                if (!bien || typeof bien !== 'object') {
                    return;
                }

                const section = document.createElement('div');
                section.className = 'campagne-subsection';

                const titleButton = document.createElement('button');
                titleButton.type = 'button';
                titleButton.className = 'campagne-subsection-title collapsed';

                const titleContent = document.createElement('div');
                titleContent.className = 'title-content';

                const icon = document.createElement('i');
                icon.className = 'fas fa-building';
                titleContent.appendChild(icon);

                const titleText = document.createElement('span');
                const titleParts = [`Bien ${index + 1}`];
                if (Object.prototype.hasOwnProperty.call(bien, 'typeBien') && bien.typeBien) {
                    titleParts.push(`- ${formatValue(bien.typeBien, 'typeBien', bien)}`);
                } else if (Object.prototype.hasOwnProperty.call(bien, 'localisation') && bien
                    .localisation) {
                    titleParts.push(`- ${formatValue(bien.localisation, 'localisation', bien)}`);
                }
                titleText.textContent = titleParts.join(' ');
                titleContent.appendChild(titleText);

                titleButton.appendChild(titleContent);

                const toggleIcon = document.createElement('i');
                toggleIcon.className = 'fas fa-chevron-down toggle-icon';
                titleButton.appendChild(toggleIcon);

                const body = document.createElement('div');
                body.className = 'campagne-subsection-body';

                let hasContent = false;
                const appendRow = (key, value) => {
                    body.appendChild(buildFieldRow(key, value, bien));
                    hasContent = true;
                };

                bienFieldOrder
                    .filter(key => Object.prototype.hasOwnProperty.call(bien, key))
                    .forEach(key => appendRow(key, bien[key]));

                Object.keys(bien)
                    .filter(key => !bienFieldOrder.includes(key) && key !== 'idQuestCampagneF' && !
                        bienExcludedFields.has(key))
                    .forEach(key => {
                        const value = bien[key];
                        if (value === undefined) {
                            return;
                        }
                        if (value !== null && typeof value === 'object') {
                            return;
                        }
                        appendRow(key, value);
                    });

                if (!hasContent) {
                    const emptyDetails = document.createElement('div');
                    emptyDetails.className = 'campagne-subempty';
                    emptyDetails.textContent = 'Aucun détail supplémentaiienre pour ce bien.';
                    body.appendChild(emptyDetails);
                }

                const setExpandedState = expanded => {
                    if (expanded) {
                        titleButton.classList.remove('collapsed');
                        body.classList.add('expanded');
                        body.style.maxHeight = `${body.scrollHeight}px`;
                        requestAnimationFrame(() => {
                            if (!titleButton.classList.contains('collapsed')) {
                                body.style.maxHeight = 'none';
                            }
                        });
                    } else {
                        titleButton.classList.add('collapsed');
                        body.classList.remove('expanded');
                        const currentHeight = body.scrollHeight;
                        body.style.maxHeight = `${currentHeight}px`;
                        requestAnimationFrame(() => {
                            body.style.maxHeight = '0';
                        });
                    }
                };

                titleButton.addEventListener('click', () => {
                    const willExpand = titleButton.classList.contains('collapsed');
                    setExpandedState(willExpand);
                });

                section.appendChild(titleButton);
                section.appendChild(body);
                container.appendChild(section);

                setExpandedState(index === 0);
            });

            return container;
        }

        function buildFieldsAccordion(sectionsConfig, dataItem, fallbackFields = []) {
            if (!Array.isArray(sectionsConfig) || sectionsConfig.length === 0) {
                return null;
            }

            const container = document.createElement('div');
            container.className = 'campagne-subaccordion';

            const processedFields = new Set();

            const createSection = (sectionConfig, index) => {
                if (!sectionConfig || !Array.isArray(sectionConfig.fields) || sectionConfig.fields.length ===
                    0) {
                    return null;
                }

                const section = document.createElement('div');
                section.className = 'campagne-subsection';

                const titleButton = document.createElement('button');
                titleButton.type = 'button';
                titleButton.className = 'campagne-subsection-title collapsed';

                const titleContent = document.createElement('div');
                titleContent.className = 'title-content';

                const icon = document.createElement('i');
                icon.className = `fas ${sectionConfig.icon || 'fa-folder'}`;
                titleContent.appendChild(icon);

                const titleText = document.createElement('span');
                titleText.textContent = sectionConfig.title || `Bloc ${index + 1}`;
                titleContent.appendChild(titleText);

                titleButton.appendChild(titleContent);

                const toggleIcon = document.createElement('i');
                toggleIcon.className = 'fas fa-chevron-down toggle-icon';
                titleButton.appendChild(toggleIcon);

                const body = document.createElement('div');
                body.className = 'campagne-subsection-body';

                sectionConfig.fields.forEach(fieldKey => {
                    processedFields.add(fieldKey);
                    const fieldValue = Object.prototype.hasOwnProperty.call(dataItem, fieldKey) ?
                        dataItem[fieldKey] : null;
                    body.appendChild(buildFieldRow(fieldKey, fieldValue, dataItem));
                });

                const setExpandedState = expanded => {
                    if (expanded) {
                        titleButton.classList.remove('collapsed');
                        body.classList.add('expanded');
                        body.style.maxHeight = `${body.scrollHeight}px`;
                        requestAnimationFrame(() => {
                            if (!titleButton.classList.contains('collapsed')) {
                                body.style.maxHeight = 'none';
                            }
                        });
                    } else {
                        titleButton.classList.add('collapsed');
                        body.classList.remove('expanded');
                        const currentHeight = body.scrollHeight;
                        body.style.maxHeight = `${currentHeight}px`;
                        requestAnimationFrame(() => {
                            body.style.maxHeight = '0';
                        });
                    }
                };

                titleButton.addEventListener('click', () => {
                    const willExpand = titleButton.classList.contains('collapsed');
                    setExpandedState(willExpand);
                });

                section.appendChild(titleButton);
                section.appendChild(body);
                setExpandedState(index === 0);

                return section;
            };

            sectionsConfig.forEach((sectionConfig, index) => {
                const section = createSection(sectionConfig, index);
                if (section) {
                    container.appendChild(section);
                }
            });

            const remainingFields = Array.isArray(fallbackFields) ? fallbackFields.filter(fieldKey => !
                processedFields.has(fieldKey)) : [];

            if (remainingFields.length > 0) {
                const additionalSection = createSection({
                    title: 'Autres informations',
                    icon: 'fa-info-circle',
                    fields: remainingFields
                }, container.children.length);

                if (additionalSection) {
                    container.appendChild(additionalSection);
                }
            }

            return container.children.length > 0 ? container : null;
        }

        function buildGroupSection(group, dataItem, isInitiallyOpen = false) {
            const section = document.createElement('div');
            section.className = 'campagne-section';

            const titleButton = document.createElement('button');
            titleButton.className = 'campagne-section-title';
            titleButton.type = 'button';

            const titleContent = document.createElement('div');
            titleContent.className = 'title-content';

            const icon = document.createElement('i');
            icon.className = `fas ${group.icon}`;
            titleContent.appendChild(icon);

            const text = document.createElement('span');
            text.textContent = group.title;
            titleContent.appendChild(text);

            titleButton.appendChild(titleContent);

            const toggleIcon = document.createElement('i');
            toggleIcon.className = 'fas fa-chevron-down toggle-icon';
            titleButton.appendChild(toggleIcon);

            const body = document.createElement('div');
            body.className = 'campagne-section-body';

            if (Array.isArray(group.accordionSections) && group.accordionSections.length > 0) {
                const accordion = buildFieldsAccordion(group.accordionSections, dataItem, group.fields);
                if (accordion) {
                    body.appendChild(accordion);
                }
            } else if (Array.isArray(group.fields)) {
                group.fields.forEach(fieldKey => {
                    const fieldValue = Object.prototype.hasOwnProperty.call(dataItem, fieldKey) ? dataItem[
                        fieldKey] : null;
                    body.appendChild(buildFieldRow(fieldKey, fieldValue, dataItem));
                });
            }

            if (group.includeBiens) {
                body.appendChild(buildBiensAccordion(Array.isArray(dataItem.biens) ? dataItem.biens : []));
            }

            const setExpandedState = expanded => {
                if (expanded) {
                    titleButton.classList.remove('collapsed');
                    body.classList.add('expanded');
                    body.style.maxHeight = `${body.scrollHeight}px`;
                    requestAnimationFrame(() => {
                        if (!titleButton.classList.contains('collapsed')) {
                            body.style.maxHeight = 'none';
                        }
                    });
                } else {
                    titleButton.classList.add('collapsed');
                    body.classList.remove('expanded');
                    const currentHeight = body.scrollHeight;
                    body.style.maxHeight = `${currentHeight}px`;
                    requestAnimationFrame(() => {
                        body.style.maxHeight = '0';
                    });
                }
            };

            titleButton.addEventListener('click', () => {
                const willExpand = titleButton.classList.contains('collapsed');
                setExpandedState(willExpand);
            });

            section.appendChild(titleButton);
            section.appendChild(body);
            setExpandedState(isInitiallyOpen);

            return section;
        }

        function buildCampagneCard(dataItem, index) {
            const card = document.createElement('div');
            card.className = 'campagne-card';

            const header = document.createElement('div');
            header.className = 'campagne-card-header d-flex justify-content-between align-items-center';

            const title = document.createElement('span');
            title.textContent = `Campagne ${index + 1}`;

            const badge = document.createElement('span');
            badge.className = 'badge badge-light text-uppercase';
            badge.textContent = Object.prototype.hasOwnProperty.call(dataItem, 'estDisponible') ? formatValue(
                dataItem.estDisponible, 'estDisponible', dataItem) : '—';

            header.appendChild(title);
            header.appendChild(badge);

            const body = document.createElement('div');
            body.className = 'campagne-card-body';

            const accordion = document.createElement('div');
            accordion.className = 'campagne-accordion';

            fieldGroups.forEach((group, groupIndex) => {
                accordion.appendChild(buildGroupSection(group, dataItem, groupIndex === 0));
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

        if (Array.isArray(campagneCbData) && campagneCbData.length > 0) {
            feedbackEl.remove();
            campagneCbData.forEach((item, index) => {
                contentEl.appendChild(buildCampagneCard(item, index));
            });
        } else {
            const contextKey = parseContextIdentifier();
            if (!contextKey) {
                feedbackEl.textContent = "Impossible de déterminer l'identifiant dans l'URL.";
                feedbackEl.classList.replace('text-muted', 'text-danger');
                return;
            }

            const urlRoot = urlRootInput.value.replace(/\/+$/, '');
            const endpoint =
                `${urlRoot}/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getDataCampagneCb&${contextKey.param}=${encodeURIComponent(contextKey.value)}`;

            fetch(endpoint)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Erreur ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    feedbackEl.remove();

                    if (!Array.isArray(data) || data.length === 0) {
                        const emptyState = document.createElement('div');
                        emptyState.className = 'alert alert-light text-center m-0';
                        emptyState.textContent = 'Aucune donnée de campagne trouvée pour cette fiche.';
                        contentEl.appendChild(emptyState);
                        return;
                    }

                    data.forEach((item, index) => {
                        contentEl.appendChild(buildCampagneCard(item, index));
                    });
                })
                .catch(error => {
                    feedbackEl.textContent = `Une erreur est survenue lors du chargement : ${error.message}`;
                    feedbackEl.classList.replace('text-muted', 'text-danger');
                });
        }
    });
</script>

<style>
    #scriptModalOverlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }

    #scriptModalOverlay.show {
        display: flex;
    }

    #scriptModalContainer {
        background: #fff;
        border-radius: 8px;
        width: 90%;
        max-width: 1200px;
        max-height: 85vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        overflow: hidden;
    }

    #scriptModalHeader {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        background: #007bff;
        color: #fff;
    }

    #scriptModalHeader h5 {
        margin: 0;
        font-size: 1.1rem;
    }

    #scriptModalCloseX {
        background: none;
        border: none;
        color: #fff;
        font-size: 1.5rem;
        cursor: pointer;
        line-height: 1;
        padding: 0;
    }

    #scriptModalCloseX:hover {
        opacity: 0.8;
    }

    #scriptModalBody {
        flex: 1;
        overflow: hidden;
    }

    #scriptModalBody iframe {
        width: 100%;
        height: 70vh;
        border: none;
        display: block;
    }

    #scriptModalFooter {
        padding: 10px 16px;
        text-align: right;
        border-top: 1px solid #e5e5e5;
        background: #f8f9fa;
    }
</style>

<script>
    (function() {
        // Créer le modal dynamiquement et l'ajouter au body
        const modalHTML = `
        <div id="scriptModalOverlay">
            <div id="scriptModalContainer">
                <div id="scriptModalHeader">
                    <h5><i class="fas fa-file-alt mr-2"></i>Script Campagne</h5>
                    <button type="button" id="scriptModalCloseX" aria-label="Fermer">&times;</button>
                </div>
                <div id="scriptModalBody">
                    <iframe id="scriptIframe" src=""></iframe>
                </div>
                <div id="scriptModalFooter">
                    <button type="button" class="btn btn-secondary" id="scriptModalCloseBtn">Fermer</button>
                </div>
            </div>
        </div>
    `;

        // Ajouter le modal au body s'il n'existe pas déjà
        if (!document.getElementById('scriptModalOverlay')) {
            document.body.insertAdjacentHTML('beforeend', modalHTML);
        }

        const voirScriptBtn = document.getElementById('voirScriptBtn');
        const modalOverlay = document.getElementById('scriptModalOverlay');
        const scriptIframe = document.getElementById('scriptIframe');
        const closeX = document.getElementById('scriptModalCloseX');
        const closeBtn = document.getElementById('scriptModalCloseBtn');
        const urlRootInput = document.getElementById('campagneCbUrlRoot');
        const campagneCbDataInput = document.getElementById('campagneCbDataJson');

        function getIdFromUrl() {
            const pathParts = window.location.pathname.split('/').filter(Boolean);
            const lowerParts = pathParts.map(part => part.toLowerCase());

            if (lowerParts.includes('company')) {
                const idx = lowerParts.indexOf('company');
                return {
                    id: pathParts[idx + 1] || null,
                    type: 'company'
                };
            }

            if (lowerParts.includes('contact')) {
                const idx = lowerParts.indexOf('contact');
                return {
                    id: pathParts[idx + 1] || null,
                    type: 'contact'
                };
            }

            return null;
        }

        function hasCampagneData() {
            if (campagneCbDataInput && campagneCbDataInput.value) {
                try {
                    const data = JSON.parse(campagneCbDataInput.value);
                    if (Array.isArray(data) && data.length > 0) {
                        return true;
                    }
                } catch (e) {}
            }

            const contentEl = document.getElementById('campagneCbContent');
            if (contentEl && contentEl.querySelector('.campagne-card')) {
                return true;
            }

            return false;
        }

        function checkAndOpenModal() {
            if (hasCampagneData()) {
                openModal();
                return;
            }

            const context = getIdFromUrl();
            if (!context || !context.id) {
                alert('Impossible de déterminer l\'identifiant.');
                return;
            }

            const urlRoot = urlRootInput.value.replace(/\/+$/, '');
            const endpoint =
                `${urlRoot}/public/json/campagne_cabinet_bruno/CampagneCb.php?action=getDataCampagneCb&${context.type === 'company' ? 'idCompanyGroup' : 'idContactGroup'}=${encodeURIComponent(context.id)}`;

            voirScriptBtn.disabled = true;
            voirScriptBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Vérification...';

            fetch(endpoint)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Erreur ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    voirScriptBtn.disabled = false;
                    voirScriptBtn.innerHTML = 'Voir le script';

                    if (Array.isArray(data) && data.length > 0) {
                        openModal();
                    } else {
                        alert('Pas encore prospecté');
                    }
                })
                .catch(error => {
                    voirScriptBtn.disabled = false;
                    voirScriptBtn.innerHTML = 'Voir le script';
                    alert('Erreur lors de la vérification : ' + error.message);
                });
        }

        function openModal() {
            const urlRoot = urlRootInput.value.replace(/\/+$/, '');
            const context = getIdFromUrl();
            if (context && context.id) {
                scriptIframe.src = `${urlRoot}/Campagne/script/8/${context.id}/${context.type}`;
            }
            modalOverlay.classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            modalOverlay.classList.remove('show');
            scriptIframe.src = '';
            document.body.style.overflow = '';
        }

        if (voirScriptBtn) {
            voirScriptBtn.addEventListener('click', function(e) {
                e.preventDefault();
                openModal();
            });
        }

        if (closeX) closeX.addEventListener('click', closeModal);
        if (closeBtn) closeBtn.addEventListener('click', closeModal);

        // Fermer en cliquant sur le backdrop
        if (modalOverlay) {
            modalOverlay.addEventListener('click', function(e) {
                if (e.target === modalOverlay) {
                    closeModal();
                }
            });
        }

        // Fermer avec la touche Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modalOverlay && modalOverlay.classList.contains('show')) {
                closeModal();
            }
        });
    })();
</script>
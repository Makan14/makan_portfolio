/**
 * Comportements du portfolio : thème, filtres, apparition, menu mobile.
 * Aucune dépendance externe, code en français.
 */
(function () {
    'use strict';

    /* ---------------------------------------------------------------------
       Thème sombre et clair, mémorisé dans le navigateur.
       --------------------------------------------------------------------- */
    var racine = document.documentElement;
    var boutonTheme = document.getElementById('bouton-theme');

    function appliquerTheme(theme) {
        racine.setAttribute('data-theme', theme);
        try {
            localStorage.setItem('portfolio-theme', theme);
        } catch (e) {
            // Stockage indisponible : le thème reste appliqué pour la page.
        }
        if (boutonTheme) {
            var libelle = theme === 'clair' ? 'Activer le thème sombre' : 'Activer le thème clair';
            boutonTheme.setAttribute('aria-label', libelle);
            boutonTheme.setAttribute('title', libelle);
        }
    }

    if (boutonTheme) {
        boutonTheme.addEventListener('click', function () {
            appliquerTheme(racine.getAttribute('data-theme') === 'clair' ? 'sombre' : 'clair');
        });
    }

    /* ---------------------------------------------------------------------
       Défilement animé : bouton « Explore mon portfolio » et liens d'ancre.
       --------------------------------------------------------------------- */
    document.querySelectorAll('[data-defilement]').forEach(function (lien) {
        lien.addEventListener('click', function (evenement) {
            var cible = document.querySelector(lien.getAttribute('href'));
            if (!cible) {
                return;
            }
            evenement.preventDefault();
            cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
            // Ferme le menu mobile si ouvert.
            var navigation = document.querySelector('.entete__navigation');
            if (navigation) {
                navigation.classList.remove('est-ouverte');
            }
        });
    });

    /* ---------------------------------------------------------------------
       Menu mobile.
       --------------------------------------------------------------------- */
    var boutonMenu = document.getElementById('bouton-menu');
    var navigation = document.querySelector('.entete__navigation');
    if (boutonMenu && navigation) {
        boutonMenu.addEventListener('click', function () {
            var ouvert = navigation.classList.toggle('est-ouverte');
            boutonMenu.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        });
    }

    /* ---------------------------------------------------------------------
       Filtres des projets, sans rechargement de page.
       Chaque carte porte ses isotopes ; le bouton « Tous » affiche tout.
       --------------------------------------------------------------------- */
    function installerFiltres(selecteurZone, attributCarte) {
        var zone = document.querySelector(selecteurZone);
        if (!zone) {
            return;
        }

        var boutons = zone.querySelectorAll('[data-filtre]');
        var cartesSection = document.querySelectorAll('[data-section-filtrable="' + zone.id + '"]');

        function filtrer(isotope) {
            var visibles = 0;
            cartesSection.forEach(function (carte) {
                // Un élément peut porter plusieurs isotopes : l'attribut
                // contient leurs slugs séparés par des espaces.
                var isotopesCarte = (carte.getAttribute(attributCarte) || '').split(/\s+/);
                var correspond = isotope === 'tous' || isotopesCarte.indexOf(isotope) !== -1;
                // Un élément réaffiché doit être visible immédiatement, même si
                // l'animation d'apparition au défilement ne l'a pas traité.
                carte.classList.toggle('est-visible', correspond);
                carte.hidden = !correspond;
                if (correspond) {
                    visibles += 1;
                }
            });

            var messageVide = document.getElementById(zone.id === 'filtres-projets' ? 'projets-vide' : zone.id + '-vide');
            if (messageVide) {
                messageVide.hidden = visibles > 0;
            }
        }

        boutons.forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                boutons.forEach(function (autre) {
                    autre.classList.remove('est-actif');
                    autre.setAttribute('aria-pressed', 'false');
                });
                bouton.classList.add('est-actif');
                bouton.setAttribute('aria-pressed', 'true');
                filtrer(bouton.getAttribute('data-filtre'));
            });
        });
    }

    installerFiltres('#filtres-projets', 'data-isotope');
    installerFiltres('#filtres-diplomes', 'data-isotope-diplome');

    /* La bibliothèque Logos montre les champs liés à la catégorie choisie. */
    var selecteurCategorieLogo = document.querySelector('[data-categorie-logo]');
    if (selecteurCategorieLogo) {
        var champLienReseau = document.querySelector('[data-champ-reseau-logo]');
        var champBlocsCompetences = document.querySelector('[data-champ-blocs-logo]');
        var actualiserChampsCategorieLogo = function () {
            if (champLienReseau) {
                champLienReseau.hidden = selecteurCategorieLogo.value !== 'reseaux_sociaux';
            }
            if (champBlocsCompetences) {
                champBlocsCompetences.hidden = selecteurCategorieLogo.value !== 'competences';
            }
        };
        selecteurCategorieLogo.addEventListener('change', actualiserChampsCategorieLogo);
        actualiserChampsCategorieLogo();
    }

    /* Masque automatiquement la notification verte de confirmation. */
    document.querySelectorAll('[data-notification-temporaire]').forEach(function (notification) {
        window.setTimeout(function () {
            notification.style.transition = 'opacity 250ms ease, transform 250ms ease';
            notification.style.opacity = '0';
            notification.style.transform = 'translate(-50%, -8px)';
            window.setTimeout(function () { notification.remove(); }, 280);
        }, 4500);
    });

    /* ---------------------------------------------------------------------
       Apparition progressive des sections au défilement.
       --------------------------------------------------------------------- */
    var elementsAAnimer = document.querySelectorAll('.apparition');
    if ('IntersectionObserver' in window && elementsAAnimer.length > 0) {
        var observateur = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (entree) {
                if (entree.isIntersecting) {
                    entree.target.classList.add('est-visible');
                    observateur.unobserve(entree.target);
                }
            });
        }, { threshold: 0.12 });

        elementsAAnimer.forEach(function (element) {
            observateur.observe(element);
        });
    } else {
        elementsAAnimer.forEach(function (element) {
            element.classList.add('est-visible');
        });
    }

    /* ---------------------------------------------------------------------
       Bouton de retour en haut, visible après le premier écran.
       --------------------------------------------------------------------- */
    var retourHaut = document.getElementById('retour-haut');
    if (retourHaut) {
        window.addEventListener('scroll', function () {
            retourHaut.classList.toggle('est-visible', window.scrollY > 400);
        }, { passive: true });

        retourHaut.addEventListener('click', function (evenement) {
            evenement.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ---------------------------------------------------------------------
       Lignes de technologies : ajout et suppression dans le back-office.
       --------------------------------------------------------------------- */
    var listeTechnos = document.querySelector('[data-collection-technologies]');
    var boutonAjout = document.querySelector('[data-ajout-technologie]');
    if (listeTechnos && boutonAjout) {
        boutonAjout.addEventListener('click', function (evenement) {
            evenement.preventDefault();
            var prototype = listeTechnos.getAttribute('data-prototype');
            if (!prototype) {
                return;
            }
            var index = listeTechnos.querySelectorAll('[data-ligne-technologie]').length;
            var contenu = prototype.replace(/__name__/g, String(index));
            var conteneur = document.createElement('div');
            conteneur.setAttribute('data-ligne-technologie', '');
            conteneur.innerHTML = contenu;
            listeTechnos.appendChild(conteneur);
        });

        listeTechnos.addEventListener('click', function (evenement) {
            var bouton = evenement.target.closest('[data-suppression-technologie]');
            if (!bouton) {
                return;
            }
            evenement.preventDefault();
            var ligne = bouton.closest('[data-ligne-technologie]');
            if (ligne) {
                ligne.remove();
            }
        });
    }
})();

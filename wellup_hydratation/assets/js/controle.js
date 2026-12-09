/* =====================================================================
   WellUp — Contrôle de saisie côté client (JavaScript, sans HTML5 required)
   Chaque formulaire marqué data-controle est vérifié avant l'envoi.
   Règles déclarées sur les champs (attributs data-*) :
     data-requis            champ obligatoire
     data-min / data-max    longueur minimale / maximale du texte
     data-nom               lettres, espaces, apostrophe et tiret uniquement
     data-email             adresse e-mail valide
     data-mdp               8 caractères minimum, au moins une lettre et un chiffre
     data-pareil="champ"    doit être identique au champ indiqué (confirmation)
     data-date              date valide (AAAA-MM-JJ)
     data-apres="champ"     date strictement postérieure à celle du champ indiqué
     data-pas-passe         date qui ne doit pas être déjà passée
     data-entre             date comprise entre les attributs min et max du champ
     data-entier            nombre entier
    data-vmin / data-vmax  valeur numérique minimale / maximale
    data-pas-futur         date qui ne doit pas être dans le futur
    data-heure             heure valide (HH:MM)
    data-heure-de="champ"  heure non future si la date du champ indiqué est aujourd'hui
    data-choix             bouton radio : un choix est obligatoire
    data-label="..."       nom du champ dans les messages
   Le serveur (PHP) refait TOUS ces contrôles : le JS améliore le confort,
   il ne remplace pas la validation serveur.
   ===================================================================== */
(function () {
  'use strict';

  function aujourdHui() {
    var d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  function dateValide(v) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) return false;
    var p = v.split('-').map(Number), d = new Date(p[0], p[1] - 1, p[2]);
    return d.getFullYear() === p[0] && d.getMonth() === p[1] - 1 && d.getDate() === p[2];
  }

  function fr(d) { return d.split('-').reverse().join('/'); }

  /** Retourne le message d'erreur du champ, ou '' s'il est valide. */
  function verifier(champ, form) {
    var v = (champ.value || '').trim(), ds = champ.dataset, nom = ds.label || 'Ce champ';

    if (champ.type === 'radio') {
      if (ds.choix === undefined) return '';
      return form.querySelector('input[name="' + champ.name + '"]:checked') ? '' : nom + ' est obligatoire.';
    }

    if (v === '') {
      return ds.requis !== undefined ? nom + ' est obligatoire.' : '';
    }
    if (ds.entier !== undefined && !/^\d+$/.test(v)) return nom + ' doit être un nombre entier.';
    if (ds.vmin && +v < +ds.vmin) return nom + ' doit être au moins ' + ds.vmin + '.';
    if (ds.vmax && +v > +ds.vmax) return nom + ' ne doit pas dépasser ' + ds.vmax + '.';
    if (ds.heure !== undefined) {
      if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(v.slice(0, 5))) return nom + ' : heure invalide (HH:MM).';
      if (ds.heureDe) {
        var jour = form.elements[ds.heureDe], d = new Date();
        var now = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        if (jour && jour.value === aujourdHui() && v.slice(0, 5) > now) return nom + ' ne peut pas être dans le futur.';
      }
      return '';
    }
    if (ds.min && v.length < +ds.min) return nom + ' doit contenir au moins ' + ds.min + ' caractères.';
    if (ds.max && v.length > +ds.max) return nom + ' ne doit pas dépasser ' + ds.max + ' caractères.';
    if (ds.nom !== undefined && !/^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ '\-]*$/.test(v)) {
      return nom + ' ne doit contenir que des lettres, espaces, apostrophes ou tirets.';
    }
    if (ds.email !== undefined && !/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(v)) return 'Adresse e-mail invalide (ex. : nom@gmail.com).';
    if (ds.mdp !== undefined && (v.length < 8 || !/[A-Za-z]/.test(v) || !/\d/.test(v))) {
      return 'Le mot de passe doit contenir 8 caractères minimum, avec au moins une lettre et un chiffre.';
    }
    if (ds.pareil) {
      var autre = form.elements[ds.pareil];
      if (autre && autre.value !== champ.value) return 'Les deux mots de passe ne correspondent pas.';
    }
    if (ds.date !== undefined || ds.apres || ds.pasPasse !== undefined || ds.pasFutur !== undefined || ds.entre !== undefined) {
      if (!dateValide(v)) return nom + ' : date invalide.';
      if (ds.apres) {
        var ref = form.elements[ds.apres];
        if (ref && dateValide(ref.value) && v <= ref.value) return 'La date de fin doit être postérieure à la date de début.';
      }
      if (ds.pasPasse !== undefined && v < aujourdHui()) return nom + ' ne peut pas être déjà passée.';
      if (ds.pasFutur !== undefined && v > aujourdHui()) return nom + ' ne peut pas être dans le futur.';
      if (ds.entre !== undefined && ((champ.min && v < champ.min) || (champ.max && v > champ.max))) {
        return 'La date doit être comprise entre le ' + fr(champ.min) + ' et le ' + fr(champ.max) + '.';
      }
    }
    return '';
  }

  /** Affiche (ou retire) le message sous le champ. */
  function afficher(champ, message) {
    var bloc = champ.closest('.etape-champ, .champ') || champ.parentNode;
    var msg = bloc.querySelector('.msg-erreur.js');
    if (message) {
      if (!msg) {
        msg = document.createElement('div');
        msg.className = 'msg-erreur js';
        msg.setAttribute('role', 'alert');
        bloc.appendChild(msg);
      }
      msg.textContent = message;
      bloc.classList.add('erreur');
      champ.setAttribute('aria-invalid', 'true');
    } else {
      if (msg) msg.remove();
      if (!bloc.querySelector('.msg-erreur')) bloc.classList.remove('erreur');
      champ.removeAttribute('aria-invalid');
    }
  }

  function champsDe(form) {
    return Array.prototype.filter.call(form.elements, function (c) {
      return c.matches('[data-requis],[data-min],[data-max],[data-nom],[data-email],[data-mdp],[data-pareil],[data-date],[data-apres],[data-pas-passe],[data-entre],[data-entier],[data-vmin],[data-vmax],[data-pas-futur],[data-heure],[data-choix]');
    });
  }

  function brancher(form) {
    var champs = champsDe(form);

    // Contrôle en direct : à la sortie du champ, puis à chaque frappe une fois une erreur affichée
    champs.forEach(function (c) {
      c.addEventListener('blur', function () { afficher(c, verifier(c, form)); });
      c.addEventListener('input', function () {
        if (c.getAttribute('aria-invalid')) afficher(c, verifier(c, form));
      });
    });

    form.addEventListener('submit', function (ev) {
      var premier = null;
      champsDe(form).forEach(function (c) {
        var m = verifier(c, form);
        afficher(c, m);
        if (m && !premier) premier = c;
      });
      if (premier) {
        ev.preventDefault();
        ev.stopImmediatePropagation(); // pas de boîte de confirmation si le formulaire est invalide
        premier.focus();
      }
    }, true); // phase de capture : passe avant les confirmations data-confirm
  }

  document.querySelectorAll('form[data-controle]').forEach(brancher);

  // Raccourcis de quantité (boutons data-quantite) et changement de date → revérifier l'heure
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-quantite]');
    if (!b || !b.form) return;
    var q = b.form.elements.quantite;
    q.value = b.dataset.quantite;
    afficher(q, verifier(q, b.form));
  });


})();

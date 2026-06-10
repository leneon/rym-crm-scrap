// Variables globales pour les modales
let currentDelegationStep = 1
let currentRVStep = 1
let selectedDate = null
let selectedTime = null

document.addEventListener("DOMContentLoaded", () => {
  // Handle form interactions
  setupFormInteractions()

  // Handle navigation buttons
  setupNavigationButtons()

  // Setup option buttons
  const optionButtons = document.querySelectorAll(".option-button")
  const selectedResponseInput = document.getElementById("selected-response")

  optionButtons.forEach((button) => {
    button.addEventListener("click", function (event) {
      event.preventDefault() // Prevent default behavior if any
      event.stopPropagation() // Stop event propagation to avoid conflicts

      // Remove active class from all buttons
      optionButtons.forEach((btn) => btn.classList.remove("active"))

      // Add active class to clicked button
      this.classList.add("active")

      // Store the selected value in the hidden input
      if (selectedResponseInput) {
        selectedResponseInput.value = this.getAttribute("data-value")
      }

      // Vérifier si nous sommes à l'étape 104 ou 107 pour afficher les boutons spéciaux
      const currentStep = getCurrentStep()
      const selectedValue = this.getAttribute("data-value")

      if (currentStep === "104" && selectedValue === "Oui, satisfait") {
        // Afficher le bouton de délégation
        const delegationBtn = document.createElement("div")
        delegationBtn.className = "special-buttons mt-4 text-center"
        delegationBtn.innerHTML = `
          <button id="delegation-btn" class="btn btn-primary">
            <i class="bi bi-file-earmark-text me-2"></i> Délégation
          </button>
        `

        // Vérifier si le bouton existe déjà
        if (!document.getElementById("delegation-btn")) {
          document.querySelector(".current-question").insertAdjacentElement("afterend", delegationBtn)
          // Ajouter l'événement au bouton
          document.getElementById("delegation-btn").addEventListener("click", showDelegationModal)
        }
      }

      if (currentStep === "107" && selectedValue === "Oui") {
        // Afficher le bouton de rendez-vous
        const rendezVousBtn = document.createElement("div")
        rendezVousBtn.className = "special-buttons mt-4 text-center"
        rendezVousBtn.innerHTML = `
          <button id="rendez-vous-btn" class="btn btn-success">
            <i class="bi bi-calendar-check me-2"></i> Rendez-vous
          </button>
        `

        // Vérifier si le bouton existe déjà
        if (!document.getElementById("rendez-vous-btn")) {
          document.querySelector(".current-question").insertAdjacentElement("afterend", rendezVousBtn)
          // Ajouter l'événement au bouton
          document.getElementById("rendez-vous-btn").addEventListener("click", showRendezVousModal)
        }
      }
    })
  })

  // Setup calendar button if it exists
  const calendarBtn = document.getElementById("calendar-btn")
  if (calendarBtn) {
    calendarBtn.addEventListener("click", showCalendar)
  }

  // Check if we're on the final step and update the next button to finish
  const currentStep = getCurrentStep()
  if (currentStep === "400" || currentStep === "500" || currentStep === "999") {
    const nextBtn = document.getElementById("next-btn")
    if (nextBtn) {
      nextBtn.textContent = "Terminer"
      nextBtn.classList.add("finish")
    }
  }

  // Setup calendar day selection
  setupCalendarDaySelection()

  // Setup special buttons for steps 104 and 107
  setupSpecialButtons()

  // Setup modals
  setupModals()
})

function setupFormInteractions() {
  // Handle sinistre type selection
  const sinistreSelect = document.getElementById("sinistre-select")
  if (sinistreSelect) {
    sinistreSelect.addEventListener("change", function () {
      handleSinistreTypeChange(this.value)
    })
  }

  // Handle "autre" checkboxes
  const autreCheckboxes = document.querySelectorAll(
    'input[type="checkbox"][id$="autre_degat"], input[type="checkbox"][id$="autre_incendie"], input[type="checkbox"][id$="autre_effraction"], input[type="checkbox"][id$="autre_electrique"]',
  )
  autreCheckboxes.forEach((checkbox) => {
    checkbox.addEventListener("change", function () {
      const containerId = this.getAttribute("data-container")
      handleAutreCheckbox(this, containerId)
    })
  })
}

// navigation precedent et suivant 
function setupNavigationButtons() {
  // Previous button handler
  const prevBtn = document.getElementById("prev-btn")
  if (prevBtn) {
    prevBtn.addEventListener("click", () => {
      const url = new URL(window.location.href)
      const params = url.searchParams
      const prev = params.get("prev")
      const currentStep = params.get("step")
      const currentQuestionNumber = Number.parseInt(params.get("qnum") || "1")

      if (prev) {
        // Decrement question number by 1
        const newQuestionNumber = Math.max(1, currentQuestionNumber - 1)
        // Add a parameter to indicate we want to remove the last response
        window.location.href = `?step=${prev}&qnum=${newQuestionNumber}&remove_last=1`
      } else if (currentStep && currentStep !== "1") {
        // If we're not at the first step but prev is not set, go to step 1
        window.location.href = `?step=1&qnum=1`
      }
    })
  }

  // Next button handler
  const nextBtn = document.getElementById("next-btn")
  if (nextBtn) {
    nextBtn.addEventListener("click", () => {
      // For text forms
      const textForm = document.querySelector(".text-form")
      if (textForm) {
        const textInput = textForm.querySelector('input[type="text"], textarea')
        if (textInput && textInput.value.trim() !== "") {
          // Get current question number and increment it
          const url = new URL(window.location.href);

          const currentQuestionNumber = Number.parseInt(url.searchParams.get("qnum") || "1")
          const nextQuestionNumber = currentQuestionNumber + 1

          // Add hidden input for question number
          const qnumInput = document.createElement("input")
          qnumInput.type = "hidden"
          qnumInput.name = "next_qnum"
          qnumInput.value = nextQuestionNumber.toString()
          textForm.appendChild(qnumInput)

          textForm.submit()
        } else {
          alert("Veuillez saisir une réponse avant de continuer.")
        }
        return
      }

      // For radio option forms
      const optionForm = document.querySelector(".option-form")
      if (optionForm) {
        const selectedResponseInput = document.getElementById("selected-response")

        if (selectedResponseInput && selectedResponseInput.value) {
          // Check if there's an action button for this response
          const selectedValue = selectedResponseInput.value
          const actionButtons = document.querySelector(".action-buttons")

          if (actionButtons && actionButtons.style.display !== "none") {
            // If action buttons are visible, let the user click them instead
            return
          }

          // Get current question number and increment it
          const url = new URL(window.location.href)
          console.log(url);
          const currentQuestionNumber = Number.parseInt(url.searchParams.get("qnum") || "1")
          const nextQuestionNumber = currentQuestionNumber + 1

          // Add hidden input for question number
          const qnumInput = document.createElement("input")
          qnumInput.type = "hidden"
          qnumInput.name = "next_qnum"
          qnumInput.value = nextQuestionNumber.toString()
          optionForm.appendChild(qnumInput)

          optionForm.submit()
        } else {
          alert("Veuillez sélectionner une option avant de continuer.")
        }
        return
      }

      // For complex forms
      const complexForm = document.querySelector(".complex-form")
      if (complexForm) {
        // Get current question number and increment it
        const url = new URL(window.location.href)
        const currentQuestionNumber = Number.parseInt(url.searchParams.get("qnum") || "1")
        const nextQuestionNumber = currentQuestionNumber + 1

        // Add hidden input for question number
        const qnumInput = document.createElement("input")
        qnumInput.type = "hidden"
        qnumInput.name = "next_qnum"
        qnumInput.value = nextQuestionNumber.toString()
        complexForm.appendChild(qnumInput)

        complexForm.submit()
        return
      }

      // For special steps that can be handled client-side
      const currentStep = getCurrentStep()
      if (currentStep) {
        const url = new URL(window.location.href)
        const currentQuestionNumber = Number.parseInt(url.searchParams.get("qnum") || "1")
        const nextQuestionNumber = currentQuestionNumber + 1

        if (currentStep === "500" || currentStep === "400" || currentStep === "401" || currentStep === "999") {
          // Final step, redirect to summary
          window.location.href = "?summary=1"
        } else {
          // For other steps, increment question number and continue
          window.location.href = `?step=${currentStep}&qnum=${nextQuestionNumber}`
        }
      }
    })
  }

  // Finish button handler
  const finishBtn = document.getElementById("finish-btn")
  if (finishBtn) {
    finishBtn.addEventListener("click", () => {
      window.location.href = "?summary=1"
    })
  }
}

function getCurrentStep() {
  const url = new URL(window.location.href)
  return url.searchParams.get("step")
}

function handleSinistreTypeChange(value) {
  // Get all option containers
  const messageSelection = document.getElementById("message-selection")
  const optionContainers = {
    1: document.getElementById("option1-content"), // Dégât des eaux
    2: document.getElementById("option2-content"), // Incendie
    3: document.getElementById("option3-content"), // Effraction
    4: document.getElementById("option4-content"), // Dommages électriques
  }
  const autreInput = document.querySelector('input[name="autre_sinistre"]')

  // Hide all content first
  if (messageSelection) messageSelection.style.display = "none"
  Object.values(optionContainers).forEach((container) => {
    if (container) container.style.display = "none"
  })
  if (autreInput) autreInput.style.display = "none"

  // Show appropriate content based on selection
  if (value === "") {
    // No selection
    if (messageSelection) messageSelection.style.display = "block"
  } else if (value === "5") {
    // Autre
    if (autreInput) autreInput.style.display = "block"
  } else if (optionContainers[value]) {
    // Show the selected option content
    optionContainers[value].style.display = "block"
  }
}

function handleAutreCheckbox(checkbox, containerId) {
  const container = document.getElementById(containerId)
  if (!container) return

  const autreInput = container.querySelector(".autre-text")
  if (!autreInput) return

  if (checkbox.checked) {
    autreInput.style.display = "block"
  } else {
    autreInput.style.display = "none"
    autreInput.value = "" // Reset the value
  }
}

// Show calendar for appointment scheduling
function showCalendar() {
  const calendarContainer = document.getElementById("calendar-container")
  if (calendarContainer) {
    calendarContainer.style.display = calendarContainer.style.display === "none" ? "block" : "none"
  }
}

// Setup calendar day selection
function setupCalendarDaySelection() {
  const calendarDays = document.querySelectorAll(".calendar-day")

  calendarDays.forEach((day) => {
    if (day.classList.contains("available")) {
      day.addEventListener("click", function () {
        // Remove selected class from all days
        calendarDays.forEach((d) => d.classList.remove("selected"))

        // Add selected class to clicked day
        this.classList.add("selected")

        // You could store the selected date in a hidden input if needed
        const selectedDate = this.textContent.trim()
        console.log(`Selected date: ${selectedDate}`)
      })
    }
  })
}

// Setup special buttons for steps 104 and 107
function setupSpecialButtons() {
  // Delegation button for step 104
  const delegationBtn = document.getElementById("delegation-btn")
  if (delegationBtn) {
    delegationBtn.addEventListener("click", showDelegationModal)
  }

  // Rendez-vous button for step 107
  const rendezVousBtn = document.getElementById("rendez-vous-btn")
  if (rendezVousBtn) {
    rendezVousBtn.addEventListener("click", showRendezVousModal)
  }
}

// Setup modals
function setupModals() {
  // Variables pour les modales
  const delegationModal = document.getElementById("delegationModal")
  const rendezVousModal = document.getElementById("rendezVousModal")
  const closeDelegationModal = document.getElementById("closeDelegationModal")
  const closeRendezVousModal = document.getElementById("closeRendezVousModal")

  // Variables pour la navigation dans les modales
  let currentDelegationStep = 1
  let currentRVStep = 1
  const selectedDate = null
  const selectedTime = null

  // Fermer les modales
  if (closeDelegationModal) {
    closeDelegationModal.addEventListener("click", () => {
      delegationModal.style.display = "none"
    })
  }

  if (closeRendezVousModal) {
    closeRendezVousModal.addEventListener("click", () => {
      rendezVousModal.style.display = "none"
    })
  }

  // Fermer les modales en cliquant en dehors
  window.addEventListener("click", (event) => {
    if (event.target === delegationModal) {
      delegationModal.style.display = "none"
    }
    if (event.target === rendezVousModal) {
      rendezVousModal.style.display = "none"
    }
  })

  // Navigation dans la modale de délégation
  const nextStepBtn = document.getElementById("nextStepBtn")
  const prevStepBtn = document.getElementById("prevStepBtn")
  const finishDelegationBtn = document.getElementById("finishDelegationBtn")

  if (nextStepBtn) {
    nextStepBtn.addEventListener("click", () => {
      // Valider l'étape actuelle
      if (!validateDelegationStep(currentDelegationStep)) {
        return
      }

      // Passer à l'étape suivante
      if (currentDelegationStep < 5) {
        // Masquer l'étape actuelle
        document.getElementById(`delegation-step${currentDelegationStep}`).classList.remove("active")

        // Afficher l'étape suivante
        currentDelegationStep++
        document.getElementById(`delegation-step${currentDelegationStep}`).classList.add("active")

        // Mettre à jour les indicateurs d'étape
        updateStepIndicators(currentDelegationStep, "delegation")

        // Afficher/masquer les boutons de navigation
        prevStepBtn.style.display = "block"

        if (currentDelegationStep === 5) {
          nextStepBtn.style.display = "none"
          finishDelegationBtn.style.display = "block"
        }
      }
    })
  }

  if (prevStepBtn) {
    prevStepBtn.addEventListener("click", () => {
      if (currentDelegationStep > 1) {
        // Masquer l'étape actuelle
        document.getElementById(`delegation-step${currentDelegationStep}`).classList.remove("active")

        // Afficher l'étape précédente
        currentDelegationStep--
        document.getElementById(`delegation-step${currentDelegationStep}`).classList.add("active")

        // Mettre à jour les indicateurs d'étape
        updateStepIndicators(currentDelegationStep, "delegation")

        // Afficher/masquer les boutons de navigation
        if (currentDelegationStep === 1) {
          prevStepBtn.style.display = "none"
        }

        nextStepBtn.style.display = "block"
        finishDelegationBtn.style.display = "none"
      }
    })
  }

  if (finishDelegationBtn) {
    finishDelegationBtn.addEventListener("click", () => {
      // Valider la dernière étape
      if (!validateDelegationStep(currentDelegationStep)) {
        return
      }

      // Simuler l'envoi du formulaire
      alert("Délégation en cours de traitement")
      delegationModal.style.display = "none"

      // Réinitialiser la modale pour la prochaine ouverture
      resetDelegationModal()
    })
  }

  // Navigation dans la modale de rendez-vous
  const nextStepRVBtn = document.getElementById("nextStepRVBtn")
  const prevStepRVBtn = document.getElementById("prevStepRVBtn")
  const finishRendezVousBtn = document.getElementById("finishRendezVousBtn")

  if (nextStepRVBtn) {
    nextStepRVBtn.addEventListener("click", () => {
      // Valider l'étape actuelle
      if (!validateRVStep(currentRVStep)) {
        return
      }

      // Passer à l'étape suivante
      if (currentRVStep < 4) {
        // Masquer l'étape actuelle
        document.getElementById(`rdv-step${currentRVStep}`).classList.remove("active")

        // Afficher l'étape suivante
        currentRVStep++
        document.getElementById(`rdv-step${currentRVStep}`).classList.add("active")

        // Mettre à jour les indicateurs d'étape
        updateStepIndicators(currentRVStep, "rdv")

        // Afficher/masquer les boutons de navigation
        prevStepRVBtn.style.display = "block"

        if (currentRVStep === 3) {
          // Simuler le chargement des disponibilités
          setTimeout(() => {
            document.getElementById("loading-disponibilites").style.display = "none"
            document.getElementById("disponibilites-container").style.display = "block"

            // Générer le calendrier
            generateCalendar()
          }, 1500)
        }

        if (currentRVStep === 4) {
          nextStepRVBtn.style.display = "none"
          finishRendezVousBtn.style.display = "block"

          // Mettre à jour le récapitulatif
          updateRVRecap()
        }
      }
    })
  }

  if (prevStepRVBtn) {
    prevStepRVBtn.addEventListener("click", () => {
      if (currentRVStep > 1) {
        // Masquer l'étape actuelle
        document.getElementById(`rdv-step${currentRVStep}`).classList.remove("active")

        // Afficher l'étape précédente
        currentRVStep--
        document.getElementById(`rdv-step${currentRVStep}`).classList.add("active")

        // Mettre à jour les indicateurs d'étape
        updateStepIndicators(currentRVStep, "rdv")

        // Afficher/masquer les boutons de navigation
        if (currentRVStep === 1) {
          prevStepRVBtn.style.display = "none"
        }

        nextStepRVBtn.style.display = "block"
        finishRendezVousBtn.style.display = "none"
      }
    })
  }

  if (finishRendezVousBtn) {
    finishRendezVousBtn.addEventListener("click", () => {
      // Simuler l'envoi du formulaire
      alert("Prise de rendez-vous confirmée")
      rendezVousModal.style.display = "none"

      // Réinitialiser la modale pour la prochaine ouverture
      resetRVModal()
    })
  }

  // Gestionnaire d'événements pour le bouton d'envoi de code
  const sendCodeBtn = document.getElementById("sendCodeBtn")
  if (sendCodeBtn) {
    sendCodeBtn.addEventListener("click", () => {
      alert("Un code de vérification a été envoyé au numéro de téléphone indiqué.")
      document.getElementById("codeSign").focus()
    })
  }

  // Gestionnaires d'événements pour les boutons de navigation du calendrier
  const prevWeekBtn = document.getElementById("prevWeekBtn")
  const nextWeekBtn = document.getElementById("nextWeekBtn")

  if (prevWeekBtn) {
    prevWeekBtn.addEventListener("click", () => {
      alert("Chargement de la semaine précédente")
      // Dans une application réelle, on chargerait les données de la semaine précédente
    })
  }

  if (nextWeekBtn) {
    nextWeekBtn.addEventListener("click", () => {
      alert("Chargement de la semaine suivante")
      // Dans une application réelle, on chargerait les données de la semaine suivante
    })
  }

  // Initialiser les champs avec des valeurs par défaut
  const dateDebutContrat = document.getElementById("dateDebutContrat")
  if (dateDebutContrat) {
    dateDebutContrat.addEventListener("change", function () {
      const dateDebut = new Date(this.value)
      const dateFin = new Date(dateDebut)
      dateFin.setFullYear(dateFin.getFullYear() + 1)

      document.getElementById("dateFinContrat").value = dateFin.toISOString().split("T")[0]
    })
  }
}

// Fonction pour valider les étapes de délégation
function validateDelegationStep(step) {
  switch (step) {
    case 1:
      const dateNaissance = document.getElementById("dateNaissance")
      if (!dateNaissance.value) {
        alert("Veuillez saisir votre date de naissance.")
        return false
      }
      return true

    case 2:
      // Validation de l'adresse (déjà pré-remplie)
      return true

    case 3:
      const compagnie = document.getElementById("compagnie")
      if (!compagnie.value) {
        alert("Veuillez sélectionner une compagnie d'assurance.")
        return false
      }
      return true

    case 4:
      const numPolice = document.getElementById("numPolice")
      const dateDebutContrat = document.getElementById("dateDebutContrat")
      const dateFinContrat = document.getElementById("dateFinContrat")
      const dateSinistre = document.getElementById("dateSinistre")

      if (!numPolice.value) {
        alert("Veuillez saisir le numéro de police d'assurance.")
        return false
      }
      if (!dateDebutContrat.value) {
        alert("Veuillez saisir la date de début du contrat.")
        return false
      }
      if (!dateFinContrat.value) {
        alert("Veuillez saisir la date de fin du contrat.")
        return false
      }
      if (!dateSinistre.value) {
        alert("Veuillez saisir la date du sinistre.")
        return false
      }
      return true

    case 5:
      // Validation du code de vérification
      const codeSign = document.getElementById("codeSign")
      if (codeSign.value && codeSign.value.length !== 6) {
        alert("Le code de vérification doit contenir 6 chiffres.")
        return false
      }
      return true

    default:
      return true
  }
}

// Fonction pour valider les étapes de rendez-vous
function validateRVStep(step) {
  switch (step) {
    case 1:
      const telRV = document.getElementById("telRV")
      const emailRV = document.getElementById("emailRV")

      if (!telRV.value) {
        alert("Veuillez saisir votre numéro de téléphone.")
        return false
      }
      if (!emailRV.value) {
        alert("Veuillez saisir votre adresse email.")
        return false
      }
      return true

    case 2:
      // Validation de l'adresse (déjà pré-remplie)
      return true

    case 3:
      // Vérifier si une date et un horaire ont été sélectionnés
      if (!selectedDate || !selectedTime) {
        // Ne pas bloquer la navigation, car la sélection se fait à cette étape
        return true
      }
      return true

    default:
      return true
  }
}

// Fonction pour mettre à jour les indicateurs d'étape
function updateStepIndicators(currentStep, type) {
  const stepDots = document.querySelectorAll(`.step-indicator .step-dot[data-step]`)

  stepDots.forEach((dot) => {
    const step = Number.parseInt(dot.getAttribute("data-step"))
    if (step <= currentStep) {
      dot.classList.add("active")
    } else {
      dot.classList.remove("active")
    }
  })
}

// Fonction pour réinitialiser la modale de délégation
function resetDelegationModal() {
  // Réinitialiser l'étape actuelle
  document.getElementById(`delegation-step${currentDelegationStep}`).classList.remove("active")
  document.getElementById("delegation-step1").classList.add("active")
  currentDelegationStep = 1

  // Réinitialiser les indicateurs d'étape
  updateStepIndicators(1, "delegation")

  // Réinitialiser les boutons de navigation
  document.getElementById("prevStepBtn").style.display = "none"
  document.getElementById("nextStepBtn").style.display = "block"
  document.getElementById("finishDelegationBtn").style.display = "none"

  // Réinitialiser les champs du formulaire
  document.getElementById("dateNaissance").value = ""
  document.getElementById("compagnie").value = ""
  document.getElementById("numPolice").value = ""
  document.getElementById("dateDebutContrat").value = ""
  document.getElementById("dateFinContrat").value = ""
  document.getElementById("dateSinistre").value = ""
  document.getElementById("emailSign").value = ""
  document.getElementById("telSign").value = ""
  document.getElementById("codeSign").value = ""
}

// Fonction pour réinitialiser la modale de rendez-vous
function resetRVModal() {
  // Réinitialiser l'étape actuelle
  document.getElementById(`rdv-step${currentRVStep}`).classList.remove("active")
  document.getElementById("rdv-step1").classList.add("active")
  currentRVStep = 1

  // Réinitialiser les indicateurs d'étape
  updateStepIndicators(1, "rdv")

  // Réinitialiser les boutons de navigation
  document.getElementById("prevStepRVBtn").style.display = "none"
  document.getElementById("nextStepRVBtn").style.display = "block"
  document.getElementById("finishRendezVousBtn").style.display = "none"

  // Réinitialiser les champs du formulaire
  document.getElementById("telRV").value = ""
  document.getElementById("emailRV").value = ""
  document.getElementById("commentaireRV").value = ""

  // Réinitialiser les sélections
  selectedDate = null
  selectedTime = null

  // Réinitialiser l'affichage des disponibilités
  document.getElementById("loading-disponibilites").style.display = "block"
  document.getElementById("disponibilites-container").style.display = "none"
  document.getElementById("time-slots-container").style.display = "none"
}

// Fonction pour générer le calendrier
function generateCalendar() {
  const calendarBody = document.getElementById("calendar-body")
  calendarBody.innerHTML = ""

  const today = new Date()
  const row = document.createElement("tr")

  // Générer les jours de la semaine
  for (let i = 0; i < 5; i++) {
    const day = new Date(today)
    day.setDate(today.getDate() + i)

    const cell = document.createElement("td")
    cell.textContent = day.toLocaleDateString("fr-FR")

    // Ajouter une classe pour le style
    if (i === 0) {
      cell.classList.add("bg-disponible")
    } else if (i === 1) {
      cell.classList.add("bg-mi-journee")
    } else if (i === 2) {
      cell.classList.add("bg-autre-date")
    } else if (i === 3) {
      cell.classList.add("bg-sans-rdv")
    } else {
      cell.classList.add("bg-disponible")
    }

    // Ajouter un gestionnaire d'événements pour la sélection
    cell.addEventListener("click", () => {
      // Désélectionner toutes les cellules
      const cells = calendarBody.querySelectorAll("td")
      cells.forEach((c) => c.classList.remove("selected"))

      // Sélectionner cette cellule
      cell.classList.add("selected")

      // Stocker la date sélectionnée
      selectedDate = day.toLocaleDateString("fr-FR")

      // Afficher les horaires disponibles
      showTimeSlots(day)
    })

    row.appendChild(cell)
  }

  calendarBody.appendChild(row)
}

// Fonction pour afficher les horaires disponibles
function showTimeSlots(date) {
  const timeSlotsContainer = document.getElementById("time-slots-container")
  const timeSlots = document.getElementById("time-slots")

  // Afficher le conteneur
  timeSlotsContainer.style.display = "block"

  // Vider le conteneur
  timeSlots.innerHTML = ""

  // Générer les horaires disponibles
  const hours = ["09:00", "10:30", "14:00", "15:30", "17:00"]

  hours.forEach((hour) => {
    const slot = document.createElement("div")
    slot.classList.add("time-slot")
    slot.textContent = hour

    // Ajouter un gestionnaire d'événements pour la sélection
    slot.addEventListener("click", () => {
      // Désélectionner tous les horaires
      const slots = timeSlots.querySelectorAll(".time-slot")
      slots.forEach((s) => s.classList.remove("selected"))

      // Sélectionner cet horaire
      slot.classList.add("selected")

      // Stocker l'horaire sélectionné
      selectedTime = hour
    })

    timeSlots.appendChild(slot)
  })
}

// Fonction pour mettre à jour le récapitulatif du rendez-vous
function updateRVRecap() {
  document.getElementById("dateRV-recap").textContent = selectedDate || ""
  document.getElementById("heureRV-recap").textContent = selectedTime || ""
}

// Fonction pour afficher la modale de délégation
function showDelegationModal() {
  const delegationModal = document.getElementById("delegationModal")
  if (delegationModal) {
    delegationModal.style.display = "block"
  }
}

// Fonction pour afficher la modale de rendez-vous
function showRendezVousModal() {
  const rendezVousModal = document.getElementById("rendezVousModal")
  if (rendezVousModal) {
    rendezVousModal.style.display = "block"

    // Simuler le chargement des disponibilités
    setTimeout(() => {
      document.getElementById("loading-disponibilites").style.display = "none"
      document.getElementById("disponibilites-container").style.display = "block"

      // Générer le calendrier
      generateCalendar()
    }, 1500)
  }
}

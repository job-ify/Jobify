  <!-- Modal: Άμεση αίτηση -->
  <div class="modal" id="applyModal" hidden>
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="applyTitle" aria-describedby="applySubtitle">
      <div class="modal-head">
        <div class="modal-head-copy">
          <p class="modal-kicker"><svg class="icon" aria-hidden="true"><use href="#i-zap"></use></svg> Χωρίς CV</p>
          <h2 id="applyTitle">Άμεση Αίτηση σε 30″</h2>
          <p class="modal-sub" id="applySubtitle">Συμπλήρωσε τα βασικά και η επιχείρηση θα επικοινωνήσει μαζί σου.</p>
        </div>
        <div class="modal-head-actions">
          <span class="modal-time"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg> ~30″</span>
          <button type="button" class="icon-btn" data-close-modal aria-label="Κλείσιμο παραθύρου αίτησης">
            <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
          </button>
        </div>
      </div>

      <div class="modal-body">
        <div id="applyFormView">
          <div class="apply-job-summary">
            <span class="company-logo" id="applyLogo" data-tone="amber" aria-hidden="true"><span id="applyLogoLetter">Π</span></span>
            <div class="apply-summary-main">
              <p class="apply-summary-title" id="applyJobTitle">Ηλεκτρολόγος Εγκαταστάσεων</p>
              <p class="apply-summary-meta"><span id="applyJobCompany">Παπαδόπουλος Ηλεκτρολογική</span><span aria-hidden="true">·</span><span id="applyJobLocation">Αθήνα</span></p>
            </div>
            <span class="apply-summary-salary" id="applyJobSalary">950€ – 1.200€ καθαρά</span>
          </div>

          <div class="license-note" id="licenseNote" hidden>
            <svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg>
            <p>Η θέση απαιτεί <strong>Άδεια Ασκήσεως Επαγγέλματος</strong>. Δήλωσέ την παρακάτω αν τη διαθέτεις.</p>
          </div>

          <form id="applyForm" novalidate>
            <div class="form-grid">
              <div class="form-field">
                <label for="applyName">Ονοματεπώνυμο <span class="req" aria-hidden="true">*</span></label>
                <input class="form-control" type="text" id="applyName" name="name" autocomplete="name" placeholder="π.χ. Γιάννης Παπαδόπουλος" aria-describedby="applyNameError" data-autofocus required>
                <p class="field-error" id="applyNameError" role="alert"></p>
              </div>

              <div class="form-field">
                <label for="applyPhone">Τηλέφωνο <span class="req" aria-hidden="true">*</span></label>
                <input class="form-control" type="tel" id="applyPhone" name="phone" autocomplete="tel" inputmode="tel" placeholder="π.χ. 691 234 5678" aria-describedby="applyPhoneError" required>
                <p class="field-error" id="applyPhoneError" role="alert"></p>
              </div>

              <div class="form-field form-field--full">
                <label for="applySpecialty">Ειδικότητα ΕΠΑΛ <span class="req" aria-hidden="true">*</span></label>
                <select class="form-control" id="applySpecialty" data-search name="specialty" aria-describedby="applySpecialtyError" required>
                  <option value="">Επίλεξε ειδικότητα</option>
                </select>
                <p class="field-error" id="applySpecialtyError" role="alert"></p>
              </div>

              <div class="form-field form-field--full">
                <span class="form-label">Πρόσθετα προσόντα</span>
                <div class="check-grid">
                  <label class="check-card" for="applyLicense">
                    <input type="checkbox" id="applyLicense" name="license">
                    <span class="check-box" aria-hidden="true"><svg class="icon"><use href="#i-check"></use></svg></span>
                    <span class="check-text">
                      <strong>Έχω Άδεια Ασκήσεως Επαγγέλματος</strong>
                      <span>Για εργασίες που την απαιτούν</span>
                    </span>
                  </label>
                  <label class="check-card" for="applyDriving">
                    <input type="checkbox" id="applyDriving" name="driving">
                    <span class="check-box" aria-hidden="true"><svg class="icon"><use href="#i-check"></use></svg></span>
                    <span class="check-text">
                      <strong>Έχω Δίπλωμα Οδήγησης</strong>
                      <span>Χρήσιμο για εξωτερικές εργασίες</span>
                    </span>
                  </label>
                </div>
              </div>
            </div>

            <div class="form-footer">
              <p class="privacy-note">
                <svg class="icon" aria-hidden="true"><use href="#i-lock"></use></svg>
                Τα στοιχεία σου αποστέλλονται μόνο στην επιχείρηση για αυτή τη θέση.
              </p>
              <button class="btn btn-primary btn-submit" type="submit" id="applySubmit">
                Αποστολή αίτησης
                <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
              </button>
            </div>
          </form>
        </div>

        <div class="success-panel" id="applySuccess" hidden>
          <span class="success-icon">
            <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
          </span>
          <p class="success-kicker">Η αίτηση καταχωρήθηκε</p>
          <h3>Η αίτησή σου στάλθηκε!</h3>
          <p>Η επιχείρηση θα επικοινωνήσει μαζί σου στο τηλέφωνο που δήλωσες. Καλή επιτυχία!</p>
          <div class="success-summary">
            <span id="successJobTitle">Ηλεκτρολόγος Εγκαταστάσεων</span>
            <strong id="successCompany">Παπαδόπουλος Ηλεκτρολογική</strong>
          </div>
          <div class="success-actions">
            <button class="btn btn-dark" type="button" id="closeSuccess">Τέλεια, ευχαριστώ</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Δημοσίευση αγγελίας -->
  <div class="modal" id="postModal" hidden>
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="postTitle" aria-describedby="postSubtitle">
      <div class="modal-head">
        <div class="modal-head-copy">
          <p class="modal-kicker"><svg class="icon" aria-hidden="true"><use href="#i-building"></use></svg> Για επιχειρήσεις · Δωρεάν</p>
          <h2 id="postTitle">Δημοσίευση Αγγελίας</h2>
          <p class="modal-sub" id="postSubtitle">Συμπλήρωσε τα βασικά. Η αγγελία θα εμφανιστεί άμεσα στην αρχική σελίδα.</p>
        </div>
        <div class="modal-head-actions">
          <button type="button" class="icon-btn" data-close-modal aria-label="Κλείσιμο παραθύρου δημοσίευσης">
            <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
          </button>
        </div>
      </div>

      <div class="modal-body">
        <form id="postForm" novalidate>
          <div class="form-grid">
            <div class="form-field form-field--full">
              <label for="postTitleInput">Τίτλος θέσης <span class="req" aria-hidden="true">*</span></label>
              <input class="form-control" type="text" id="postTitleInput" name="title" placeholder="π.χ. Ηλεκτρολόγος Εγκαταστάσεων" maxlength="80" aria-describedby="postTitleError" data-autofocus required>
              <p class="field-error" id="postTitleError" role="alert"></p>
            </div>

            <div class="form-field form-field--full">
              <label for="postCompany">Επωνυμία επιχείρησης <span class="req" aria-hidden="true">*</span></label>
              <input class="form-control" type="text" id="postCompany" name="company" placeholder="π.χ. Παπαδόπουλος Ηλεκτρολογική" maxlength="120" aria-describedby="postCompanyError" required>
              <p class="field-error" id="postCompanyError" role="alert"></p>
            </div>

            <div class="form-field">
              <label for="postSpecialty">Ειδικότητα ΕΠΑΛ <span class="req" aria-hidden="true">*</span></label>
              <select class="form-control" id="postSpecialty" data-search name="specialty" aria-describedby="postSpecialtyError" required>
                <option value="">Επίλεξε ειδικότητα</option>
              </select>
              <p class="field-error" id="postSpecialtyError" role="alert"></p>
            </div>

            <div class="form-field">
              <label for="postLocation">Περιοχή <span class="req" aria-hidden="true">*</span></label>
              <select class="form-control" id="postLocation" data-search name="location" aria-describedby="postLocationError" required>
                <option value="">Επίλεξε περιοχή</option>
              </select>
              <p class="field-error" id="postLocationError" role="alert"></p>
            </div>

            <div class="form-field">
              <label for="postType">Τύπος απασχόλησης <span class="req" aria-hidden="true">*</span></label>
              <select class="form-control" id="postType" name="type" aria-describedby="postTypeError" required>
                <option value="">Επίλεξε τύπο</option>
                <option value="Πλήρης">Πλήρης απασχόληση</option>
                <option value="Μερική">Μερική απασχόληση</option>
                <option value="Μαθητεία / Πρακτική">Μαθητεία / Πρακτική</option>
              </select>
              <p class="field-error" id="postTypeError" role="alert"></p>
            </div>

            <div class="form-field">
              <label for="postSalary">Μισθός <span class="optional">(προαιρετικό)</span></label>
              <input class="form-control" type="text" id="postSalary" name="salary" placeholder="π.χ. 950€ – 1.200€ καθαρά" maxlength="50">
              <p class="field-hint">Αν το αφήσεις κενό, θα εμφανιστεί «Κατόπιν συζήτησης».</p>
            </div>

            <div class="form-field form-field--full">
              <div class="label-row">
                <label for="postDescription">Σύντομη περιγραφή <span class="req" aria-hidden="true">*</span></label>
                <span class="char-count" id="postDescCount">0/240</span>
              </div>
              <textarea class="form-control" id="postDescription" name="description" rows="4" maxlength="240" placeholder="Τι θα κάνει ο εργαζόμενος, τι προσφέρει η επιχείρηση και τι είναι σημαντικό να γνωρίζει." aria-describedby="postDescriptionError" required></textarea>
              <p class="field-error" id="postDescriptionError" role="alert"></p>
            </div>

            <div class="form-field form-field--full">
              <span class="form-label">Σήματα αγγελίας</span>
              <div class="check-grid">
                <label class="check-card" for="postLicense">
                  <input type="checkbox" id="postLicense" name="license">
                  <span class="check-box" aria-hidden="true"><svg class="icon"><use href="#i-check"></use></svg></span>
                  <span class="check-text">
                    <strong>Απαιτείται Άδεια Ασκήσεως</strong>
                    <span>π.χ. ηλεκτρολόγος, ψυκτικός</span>
                  </span>
                </label>
                <label class="check-card" for="postUrgent">
                  <input type="checkbox" id="postUrgent" name="urgent">
                  <span class="check-box" aria-hidden="true"><svg class="icon"><use href="#i-check"></use></svg></span>
                  <span class="check-text">
                    <strong>Άμεση πρόσληψη</strong>
                    <span>Η απάντηση θα έρθει σε σύντομο χρονικό διάστημα.</span>
                  </span>
                </label>
              </div>
            </div>
          </div>

          <div class="form-footer">
            <p class="privacy-note">
              <svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg>
              Δημοσίευση χωρίς χρέωση. Η αγγελία εμφανίζεται αμέσως στο feed.
            </p>
            <button class="btn btn-primary btn-submit" type="submit">
              <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
              Δημοσίευση αγγελίας
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal: Λεπτομέρειες αγγελίας -->
  <div class="modal" id="jobModal" hidden>
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="jobModalTitle" aria-describedby="jobModalCompany">
      <div class="modal-head">
        <div class="modal-head-copy">
          <p class="modal-kicker"><svg class="icon" aria-hidden="true"><use href="#i-briefcase"></use></svg> Αγγελία</p>
          <h2 id="jobModalTitle">Τίτλος αγγελίας</h2>
          <p class="modal-sub" id="jobModalCompany">Επιχείρηση</p>
        </div>
        <div class="modal-head-actions">
          <button type="button" class="icon-btn" data-close-modal aria-label="Κλείσιμο παραθύρου αγγελίας">
            <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
          </button>
        </div>
      </div>

      <div class="modal-body">
        <div class="apply-job-summary">
          <span class="company-logo" id="jobModalLogo" data-tone="amber" aria-hidden="true"><span id="jobModalLogoLetter">Α</span></span>
          <div class="apply-summary-main">
            <p class="apply-summary-title" id="jobModalCompanyLine">Επιχείρηση</p>
            <p class="apply-summary-meta">
              <span id="jobModalLocation">Περιοχή</span>
              <span aria-hidden="true">·</span>
              <span id="jobModalPostedAt">Ημερομηνία</span>
            </p>
          </div>
          <span class="apply-summary-salary" id="jobModalSalary">Μισθός</span>
        </div>

        <div class="job-badges" id="jobModalBadges" style="margin-top:14px;"></div>

        <div class="job-modal-description">
          <p class="form-label" style="margin:18px 0 8px;">Περιγραφή θέσης</p>
          <p id="jobModalDescription" class="job-desc" style="font-size:14px;line-height:1.75;color:var(--slate-700);white-space:pre-wrap;"></p>
        </div>

        <div class="form-footer" style="margin-top:22px;">
          <p class="privacy-note" id="jobModalMetaNote">
            <svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg>
            Δες τις λεπτομέρειες και κάνε αίτηση όταν είσαι έτοιμος/η.
          </p>
          <button class="btn btn-primary btn-submit" type="button" id="jobModalApplyBtn">
            Άμεση αίτηση
            <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="toast-stack" id="toastStack" role="status" aria-live="polite" aria-atomic="false"></div>


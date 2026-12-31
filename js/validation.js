/*
  validation.js - client side checks for CampusGig forms.
  This only helps the user fix mistakes quickly. The PHP code
  has to repeat every check on the server later (week 4/6),
  because anyone can switch JavaScript off.
*/

// campus mail only - change the domain if the faculty uses another one
var EMAIL_PATTERN = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/;

// shows a custom message under a field and marks it invalid
function setError(field, message) {
  field.setCustomValidity(message);
  var box = field.parentElement.querySelector(".invalid-feedback");
  if (box && message) box.textContent = message;
}

// runs the bootstrap validation styles when the user presses submit
function attachSubmit(form, extraChecks, onValid) {
  form.addEventListener("submit", function (e) {
    e.preventDefault();
    if (extraChecks) extraChecks();
    form.classList.add("was-validated");
    if (form.checkValidity()) {
      onValid();
    } else {
      // jump to the first wrong field so the user does not have to hunt for it
      var bad = form.querySelector(":invalid");
      if (bad) bad.focus();
    }
  });
}

/* ---------- login ---------- */
var loginForm = document.getElementById("loginForm");
if (loginForm) {
  var lEmail = document.getElementById("email");
  var lPass = document.getElementById("password");

  attachSubmit(
    loginForm,
    function () {
      setError(
        lEmail,
        EMAIL_PATTERN.test(lEmail.value.trim())
          ? ""
          : "Enter a valid email, e.g. name@university.lk",
      );
      setError(lPass, lPass.value === "" ? "Password is required." : "");
    },
    function () {
      loginForm.submit();
    },
  );
}

/* ---------- register ---------- */
var regForm = document.getElementById("registerForm");
if (regForm) {
  var rName = document.getElementById("name");
  var rEmail = document.getElementById("email");
  var rPass = document.getElementById("password");
  var rConfirm = document.getElementById("confirm");

  attachSubmit(
    regForm,
    function () {
      setError(
        rName,
        rName.value.trim().length < 2 ? "Please enter your full name." : "",
      );
      setError(
        rEmail,
        EMAIL_PATTERN.test(rEmail.value.trim())
          ? ""
          : "Enter a valid campus email.",
      );

      // at least 8 chars with one letter and one number - simple but not silly
      var okPass =
        rPass.value.length >= 8 &&
        /[A-Za-z]/.test(rPass.value) &&
        /[0-9]/.test(rPass.value);
      setError(
        rPass,
        okPass ? "" : "Use at least 8 characters, with a letter and a number.",
      );
      setError(
        rConfirm,
        rConfirm.value === rPass.value && rConfirm.value !== ""
          ? ""
          : "Passwords do not match.",
      );
    },
    function () {
      regForm.submit();
    },
  );
}

/* ---------- post a task ---------- */
var taskForm = document.getElementById("taskForm");
if (taskForm) {
  var title = document.getElementById("title");
  var desc = document.getElementById("description");
  var deadline = document.getElementById("deadline");
  var amount = document.getElementById("amount");
  var skill = document.getElementById("skillWanted");
  var list = document.getElementById("checklistList");
  var addBtn = document.getElementById("addItem");
  var MAX_ITEMS = 4;
  var MIN_ITEMS = 2;

  // deadline can't be earlier than today
  var today = new Date().toISOString().split("T")[0];
  deadline.min = today;

  // show the amount box or the skill box depending on the chosen mode
  function updateMode() {
    var barter = document.getElementById("modeBarter").checked;
    document.getElementById("cashBox").classList.toggle("d-none", barter);
    document.getElementById("barterBox").classList.toggle("d-none", !barter);
    amount.required = !barter;
    skill.required = barter;
  }
  document.getElementById("modeCash").addEventListener("change", updateMode);
  document.getElementById("modeBarter").addEventListener("change", updateMode);
  updateMode();

  function itemCount() {
    return list.querySelectorAll(".checklist-row").length;
  }

  function refreshButtons() {
    addBtn.disabled = itemCount() >= MAX_ITEMS;
    // don't allow removing when we are already at the minimum
    list.querySelectorAll(".remove-item").forEach(function (b) {
      b.disabled = itemCount() <= MIN_ITEMS;
    });
  }

  function addItem(value) {
    var row = document.createElement("div");
    row.className = "checklist-row";
    row.innerHTML =
      '<div class="flex-grow-1">' +
      '<input type="text" class="form-control checklist-input" name="items[]" maxlength="80" required placeholder="e.g. File submitted as PDF">' +
      '<div class="invalid-feedback">Write the item or remove this row.</div></div>' +
      '<button type="button" class="btn btn-outline-secondary remove-item" aria-label="Remove item">&times;</button>';
    row.querySelector(".remove-item").addEventListener("click", function () {
      row.remove();
      refreshButtons();
    });
    if (typeof value === "string") row.querySelector("input").value = value; // saved item on the edit page
    list.appendChild(row);
    refreshButtons();
  }

  if (list) {
    addBtn.addEventListener("click", function () {
      addItem();
    });
    var saved = [];
    try {
      saved = JSON.parse(list.dataset.items || "[]");
    } catch (err) {
      saved = [];
    }
    if (saved.length) {
      saved.forEach(function (text) {
        addItem(text);
      }); // edit page: show what is saved
    } else {
      addItem();
      addItem(); // post page: start with the two required rows
    }
  }

  attachSubmit(
    taskForm,
    function () {
      setError(
        title,
        title.value.trim().length < 5
          ? "Title needs at least 5 characters."
          : "",
      );
      setError(
        desc,
        desc.value.trim().length < 20
          ? "Describe the task in at least 20 characters."
          : "",
      );

      // empty date is handled by "required", this covers a past date typed by hand
      if (deadline.value && deadline.value < today) {
        setError(deadline, "Deadline cannot be in the past.");
      } else {
        setError(deadline, deadline.value ? "" : "Pick a deadline.");
      }

      var cash = document.getElementById("modeCash").checked;
      if (cash) {
        setError(
          amount,
          amount.value !== "" && Number(amount.value) > 0
            ? ""
            : "Enter an amount greater than 0.",
        );
        setError(skill, "");
      } else {
        setError(
          skill,
          skill.value.trim() === ""
            ? "Say which skill you want in return."
            : "",
        );
        setError(amount, "");
      }
    },
    function () {
      taskForm.submit();
    },
  );
}

/* ---------- verify completion ---------- */
var verifyForm = document.getElementById("verifyForm");
if (verifyForm) {
  var checks = verifyForm.querySelectorAll(".check-item");
  var completeBtn = document.getElementById("completeBtn");
  var reason = document.getElementById("reason");

  // Mark Completed only works when every checklist box is ticked
  function updateComplete() {
    var all = true;
    checks.forEach(function (c) {
      if (!c.checked) all = false;
    });
    completeBtn.disabled = !all;
  }
  checks.forEach(function (c) {
    c.addEventListener("change", updateComplete);
  });
  updateComplete();

  // rejecting needs a reason so the applicant knows what to fix
  verifyForm.addEventListener("submit", function (e) {
    var clicked = e.submitter ? e.submitter.value : "";
    if (clicked === "reject" && reason.value.trim().length < 10) {
      e.preventDefault();
      reason.setCustomValidity("Give a short reason (10+ characters).");
      verifyForm.classList.add("was-validated");
      reason.focus();
    }
  });
  reason.addEventListener("input", function () {
    reason.setCustomValidity("");
  });
}

/* ---------- submit work (my tasks page, one form for each assigned task) ---------- */
document.querySelectorAll(".submitWorkForm").forEach(function (form) {
  var note = form.querySelector("textarea");

  attachSubmit(
    form,
    function () {
      setError(
        note,
        note.value.trim().length < 10
          ? "Write at least 10 characters about the work."
          : "",
      );
    },
    function () {
      form.submit();
    },
  );
});

/* ---------- rate the other person ---------- */
var rateForm = document.getElementById("rateForm");
if (rateForm) {
  var starError = document.getElementById("starError");

  // a star must be chosen before the form is sent
  rateForm.addEventListener("submit", function (e) {
    if (!rateForm.querySelector('input[name="score"]:checked')) {
      e.preventDefault();
      rateForm.classList.add("was-validated");
      starError.classList.add("show");
    }
  });
}

/* ---------- report a problem (dispute) ---------- */
var disputeForm = document.getElementById("disputeForm");
if (disputeForm) {
  var disputeReason = document.getElementById("disputeReason");

  attachSubmit(
    disputeForm,
    function () {
      var length = disputeReason.value.trim().length;
      setError(
        disputeReason,
        length < 10 || length > 255
          ? "Explain the problem in 10 to 255 characters."
          : "",
      );
    },
    function () {
      disputeForm.submit();
    },
  );
}

/* ---------- admin: decide a dispute (one form for each dispute) ---------- */
document.querySelectorAll(".resolveForm").forEach(function (form) {
  var note = form.querySelector("textarea");
  var picked = form.querySelector(".decision-error");

  attachSubmit(
    form,
    function () {
      var length = note.value.trim().length;
      setError(
        note,
        length < 10 || length > 255
          ? "Write a note of 10 to 255 characters."
          : "",
      );
      // one decision has to be chosen
      var chosen = form.querySelector('input[name="decision"]:checked');
      picked.classList.toggle("d-none", !!chosen);
      if (!chosen) note.setCustomValidity("Choose a decision first.");
    },
    function () {
      form.submit();
    },
  );
});

/* ---------- admin: add or rename a category (one form for the add box and one for each row) ---------- */
document.querySelectorAll(".categoryForm").forEach(function (form) {
  var name = form.querySelector('input[name="name"]');

  attachSubmit(
    form,
    function () {
      var length = name.value.trim().length;
      setError(
        name,
        length < 2 || length > 50 ? "The name needs 2 to 50 characters." : "",
      );
    },
    function () {
      form.submit();
    },
  );
});

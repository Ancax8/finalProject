    // ==========================================
    // 1. MENGAMBIL ELEMEN HTML
    // ==========================================

    // Login
    const passLogin = document.getElementById("pwd");
    const eyeLogin = document.getElementById("closeEye");

    // Register
    const registerForm = document.getElementById("registerForm");
    const inputNama = document.getElementById("nma");
    const inputUsername = document.getElementById("nma3");
    const inputTelepon = document.getElementById("tlp");
    const inputEmail = document.getElementById("mail");
    const inputPwd = document.getElementById("pwd1");
    const inputPwd2 = document.getElementById("pwd2");

    const eyeRegister = document.getElementById("eyeRegister");
    const eyeConfirm = document.getElementById("eyeConfirm");


    // ==========================================
    // 2. PINDAH FORM LOGIN DAN REGISTER
    // ==========================================

    function showForm(formId, groupClass) {
        const semuaForm = document.querySelectorAll("." + groupClass);

        semuaForm.forEach(function (form) {
            form.classList.remove("active");
        });

        const form = document.getElementById(formId);

        if (form) {
            form.classList.add("active");
        }
    }


    // ==========================================
    // 3. SHOW / HIDE PASSWORD
    // ==========================================

    function togglePassword(input, eye) {
        if (!input || !eye) return;

        const tipeBaru = input.type === "password" ? "text" : "password";
        input.type = tipeBaru;

        eye.src = tipeBaru === "text"
            ? "asset/gambar/bahan/openEye.png"
            : "asset/gambar/bahan/closeEye.png";
        eye.alt = tipeBaru === "text"
            ? "Sembunyikan password"
            : "Tampilkan password";
    }

    // Login
    if (eyeLogin) {
        eyeLogin.onclick = () => togglePassword(passLogin, eyeLogin);
    }

    // Password Register
    if (eyeRegister) {
        eyeRegister.onclick = () => togglePassword(inputPwd, eyeRegister);
    }

    // Konfirmasi Password
    if (eyeConfirm) {
        eyeConfirm.onclick = () => togglePassword(inputPwd2, eyeConfirm);
    }


    // ==========================================
    // 4. LIVE FORM VALIDATION (REGISTRASI)
    // ==========================================

    const fieldElements = {
        nma: inputNama,
        nma3: inputUsername,
        tlp: inputTelepon,
        mail: inputEmail,
        pwd1: inputPwd,
        pwd2: inputPwd2
    };

    const fieldState = {
        nma: { touched: false, valid: false, checking: false },
        nma3: {
            touched: false,
            valid: false,
            checking: false,
            lastCheckedValue: "",
            lastValid: false,
            lastMessage: "",
            timer: null,
            controller: null,
            requestSeq: 0
        },
        tlp: { touched: false, valid: false, checking: false },
        mail: {
            touched: false,
            valid: false,
            checking: false,
            lastCheckedValue: "",
            lastValid: false,
            lastMessage: "",
            timer: null,
            controller: null,
            requestSeq: 0
        },
        pwd1: { touched: false, valid: false, checking: false },
        pwd2: { touched: false, valid: false, checking: false }
    };

    function setFieldUI(key, status, message) {
        const input = fieldElements[key];
        const icon = document.getElementById("icon-" + key);
        const msg = document.getElementById("msg-" + key);

        if (!input || !icon || !msg) return;

        input.classList.remove("is-valid", "is-invalid");
        icon.classList.remove("is-valid", "is-invalid", "is-checking");
        msg.classList.remove("is-valid", "is-invalid", "is-checking");

        if (status === "valid") {
            input.classList.add("is-valid");
            icon.classList.add("is-valid");
            icon.textContent = "✓";
            msg.classList.add("is-valid");
            msg.textContent = message;
        } else if (status === "invalid") {
            input.classList.add("is-invalid");
            icon.classList.add("is-invalid");
            icon.textContent = "✕";
            msg.classList.add("is-invalid");
            msg.textContent = message;
        } else if (status === "checking") {
            icon.classList.add("is-checking");
            icon.textContent = "...";
            msg.classList.add("is-checking");
            msg.textContent = message;
        } else {
            icon.textContent = "";
            msg.textContent = "";
        }
    }

    function validateNama(forceShow = false) {
        if (!inputNama) return false;
        const raw = inputNama.value;
        const trimmed = raw.trim();

        if (!forceShow && !fieldState.nma.touched && raw === "") {
            fieldState.nma.valid = false;
            setFieldUI("nma", "neutral", "");
            return false;
        }

        if (raw.length > 0 && trimmed.length === 0) {
            fieldState.nma.valid = false;
            setFieldUI("nma", "invalid", "Nama lengkap tidak boleh hanya berisi spasi.");
            return false;
        }

        if (trimmed === "") {
            fieldState.nma.valid = false;
            setFieldUI("nma", "invalid", "Nama lengkap tidak boleh kosong.");
            return false;
        }

        if (trimmed.length < 3) {
            fieldState.nma.valid = false;
            setFieldUI("nma", "invalid", "Nama lengkap minimal 3 karakter.");
            return false;
        }

        if (trimmed.length > 100) {
            fieldState.nma.valid = false;
            setFieldUI("nma", "invalid", "Nama lengkap maksimal 100 karakter.");
            return false;
        }

        fieldState.nma.valid = true;
        setFieldUI("nma", "valid", "Nama lengkap valid.");
        return true;
    }

    function validateTelepon(forceShow = false) {
        if (!inputTelepon) return false;
        const raw = inputTelepon.value;
        const val = raw.trim();

        if (!forceShow && !fieldState.tlp.touched && raw === "") {
            fieldState.tlp.valid = false;
            setFieldUI("tlp", "neutral", "");
            return false;
        }

        if (val === "") {
            fieldState.tlp.valid = false;
            setFieldUI("tlp", "invalid", "Nomor telepon tidak boleh kosong.");
            return false;
        }

        if (!/^[0-9]+$/.test(val)) {
            fieldState.tlp.valid = false;
            setFieldUI("tlp", "invalid", "Nomor telepon hanya boleh berisi angka.");
            return false;
        }

        if (val.length < 10 || val.length > 15) {
            fieldState.tlp.valid = false;
            setFieldUI("tlp", "invalid", "Nomor telepon harus terdiri dari 10–15 digit.");
            return false;
        }

        fieldState.tlp.valid = true;
        setFieldUI("tlp", "valid", "Nomor telepon valid.");
        return true;
    }

    function validatePassword(forceShow = false) {
        if (!inputPwd) return false;
        const val = inputPwd.value;

        if (!forceShow && !fieldState.pwd1.touched && val === "") {
            fieldState.pwd1.valid = false;
            setFieldUI("pwd1", "neutral", "");
        } else if (val === "") {
            fieldState.pwd1.valid = false;
            setFieldUI("pwd1", "invalid", "Password tidak boleh kosong.");
        } else if (val.length < 8) {
            fieldState.pwd1.valid = false;
            setFieldUI("pwd1", "invalid", "Password minimal 8 karakter.");
        } else {
            fieldState.pwd1.valid = true;
            setFieldUI("pwd1", "valid", "Password memenuhi ketentuan.");
        }

        // Jika password utama berubah, validasi ulang konfirmasi password
        if (inputPwd2 && (inputPwd2.value !== "" || fieldState.pwd2.touched)) {
            validateConfirm(forceShow);
        }

        return fieldState.pwd1.valid;
    }

    function validateConfirm(forceShow = false) {
        if (!inputPwd || !inputPwd2) return false;
        const val = inputPwd2.value;

        if (!forceShow && !fieldState.pwd2.touched && val === "") {
            fieldState.pwd2.valid = false;
            setFieldUI("pwd2", "neutral", "");
            return false;
        }

        if (val === "") {
            fieldState.pwd2.valid = false;
            setFieldUI("pwd2", "invalid", "Konfirmasi password tidak boleh kosong.");
            return false;
        }

        if (val !== inputPwd.value) {
            fieldState.pwd2.valid = false;
            setFieldUI("pwd2", "invalid", "Konfirmasi password tidak sesuai.");
            return false;
        }

        fieldState.pwd2.valid = true;
        setFieldUI("pwd2", "valid", "Password sesuai.");
        return true;
    }

    async function cekKetersediaanDatabase(key, type, value) {
        const state = fieldState[key];
        const input = fieldElements[key];
        if (!input) return false;

        if (state.controller) {
            state.controller.abort();
        }

        const controller = new AbortController();
        state.controller = controller;
        state.requestSeq += 1;
        const currentSeq = state.requestSeq;

        state.checking = true;
        state.valid = false;
        setFieldUI(
            key,
            "checking",
            type === "username"
                ? "Memeriksa ketersediaan username..."
                : "Memeriksa ketersediaan email..."
        );

        try {
            const response = await fetch("cekRegistrasi.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    type: type,
                    value: value
                }),
                signal: controller.signal
            });

            const data = await response.json();
            const nilaiTerbaru = type === "email"
                ? input.value.trim().toLowerCase()
                : input.value.trim();

            // Abaikan respons lama jika pengguna sudah mengubah nilai input
            if (currentSeq !== state.requestSeq || nilaiTerbaru !== value) {
                return false;
            }

            state.checking = false;
            state.lastCheckedValue = value;
            state.lastValid = Boolean(data && data.valid);
            state.lastMessage = (data && data.message)
                ? data.message
                : (state.lastValid ? "Data tersedia." : "Data sudah digunakan.");

            state.valid = state.lastValid;
            setFieldUI(
                key,
                state.lastValid ? "valid" : "invalid",
                state.lastMessage
            );
            return state.valid;
        } catch (err) {
            if (err && err.name === "AbortError") {
                return false;
            }

            if (currentSeq === state.requestSeq) {
                state.checking = false;
                state.valid = false;
                setFieldUI(
                    key,
                    "invalid",
                    "Gagal memeriksa ketersediaan ke server. Coba lagi."
                );
            }
            return false;
        }
    }

    function validateUsername(forceShow = false, immediateCheck = false) {
        if (!inputUsername) return false;
        const state = fieldState.nma3;
        const raw = inputUsername.value;
        const val = raw.trim();

        if (state.timer) {
            clearTimeout(state.timer);
            state.timer = null;
        }

        if (!forceShow && !state.touched && raw === "") {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("nma3", "neutral", "");
            return false;
        }

        if (val === "") {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("nma3", "invalid", "Username tidak boleh kosong.");
            return false;
        }

        if (val.length < 3) {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("nma3", "invalid", "Username minimal 3 karakter.");
            return false;
        }

        if (val.length > 50) {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("nma3", "invalid", "Username maksimal 50 karakter.");
            return false;
        }

        if (!/^[a-zA-Z0-9_]+$/.test(val)) {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("nma3", "invalid", "Username hanya boleh berisi huruf, angka, dan underscore (_).");
            return false;
        }

        // Jika nilai ini baru saja diperiksa, tampilkan hasilnya langsung
        if (state.lastCheckedValue === val && !state.checking) {
            state.valid = state.lastValid;
            setFieldUI("nma3", state.lastValid ? "valid" : "invalid", state.lastMessage);
            return state.valid;
        }

        if (immediateCheck) {
            cekKetersediaanDatabase("nma3", "username", val);
            return false;
        }

        state.checking = true;
        state.valid = false;
        setFieldUI("nma3", "checking", "Memeriksa ketersediaan username...");

        state.timer = setTimeout(() => {
            cekKetersediaanDatabase("nma3", "username", val);
        }, 500);

        return false;
    }

    function validateEmail(forceShow = false, immediateCheck = false) {
        if (!inputEmail) return false;
        const state = fieldState.mail;
        const raw = inputEmail.value;
        const val = raw.trim().toLowerCase();

        if (state.timer) {
            clearTimeout(state.timer);
            state.timer = null;
        }

        if (!forceShow && !state.touched && raw === "") {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("mail", "neutral", "");
            return false;
        }

        if (val === "") {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("mail", "invalid", "Email tidak boleh kosong.");
            return false;
        }

        if (val.length > 100) {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("mail", "invalid", "Email maksimal 100 karakter.");
            return false;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) {
            if (state.controller) state.controller.abort();
            state.checking = false;
            state.valid = false;
            setFieldUI("mail", "invalid", "Format email tidak valid.");
            return false;
        }

        // Jika nilai ini baru saja diperiksa, tampilkan hasilnya langsung
        if (state.lastCheckedValue === val && !state.checking) {
            state.valid = state.lastValid;
            setFieldUI("mail", state.lastValid ? "valid" : "invalid", state.lastMessage);
            return state.valid;
        }

        if (immediateCheck) {
            cekKetersediaanDatabase("mail", "email", val);
            return false;
        }

        state.checking = true;
        state.valid = false;
        setFieldUI("mail", "checking", "Memeriksa ketersediaan email...");

        state.timer = setTimeout(() => {
            cekKetersediaanDatabase("mail", "email", val);
        }, 500);

        return false;
    }


    // ==========================================
    // 5. EVENT LISTENER LIVE VALIDATION
    // ==========================================

    if (inputNama) {
        inputNama.addEventListener("input", () => {
            fieldState.nma.touched = true;
            delete inputNama.dataset.serverError;
            validateNama(true);
        });
    }

    if (inputUsername) {
        inputUsername.addEventListener("input", () => {
            fieldState.nma3.touched = true;
            fieldState.nma3.lastCheckedValue = "";
            delete inputUsername.dataset.serverError;
            validateUsername(true, false);
        });
    }

    if (inputTelepon) {
        inputTelepon.addEventListener("input", () => {
            fieldState.tlp.touched = true;
            delete inputTelepon.dataset.serverError;
            validateTelepon(true);
        });
    }

    if (inputEmail) {
        inputEmail.addEventListener("input", () => {
            fieldState.mail.touched = true;
            fieldState.mail.lastCheckedValue = "";
            delete inputEmail.dataset.serverError;
            validateEmail(true, false);
        });
    }

    if (inputPwd) {
        inputPwd.addEventListener("input", () => {
            fieldState.pwd1.touched = true;
            delete inputPwd.dataset.serverError;
            validatePassword(true);
        });
    }

    if (inputPwd2) {
        inputPwd2.addEventListener("input", () => {
            fieldState.pwd2.touched = true;
            delete inputPwd2.dataset.serverError;
            validateConfirm(true);
        });
    }


    // ==========================================
    // 6. VALIDASI SAAT SUBMIT & INISIALISASI DATA LAMA
    // ==========================================

    if (registerForm) {
        let bypassSubmitCheck = false;

        registerForm.addEventListener("submit", async function (e) {
            if (bypassSubmitCheck) {
                bypassSubmitCheck = false;
                return;
            }

            Object.keys(fieldState).forEach((key) => {
                fieldState[key].touched = true;
            });

            const namaOk = validateNama(true);
            const tlpOk = validateTelepon(true);
            const pwdOk = validatePassword(true);
            const confirmOk = validateConfirm(true);

            const userVal = inputUsername ? inputUsername.value.trim() : "";
            const mailVal = inputEmail ? inputEmail.value.trim().toLowerCase() : "";

            // Jika username/email belum selesai dicek, cegah submit dulu lalu cek langsung
            const perluCekUser =
                fieldState.nma3.checking ||
                fieldState.nma3.lastCheckedValue !== userVal;
            const perluCekEmail =
                fieldState.mail.checking ||
                fieldState.mail.lastCheckedValue !== mailVal;

            if (perluCekUser || perluCekEmail) {
                e.preventDefault();

                const tugasCek = [];
                if (perluCekUser) {
                    const userFormatValid =
                        userVal !== "" &&
                        userVal.length >= 3 &&
                        userVal.length <= 50 &&
                        /^[a-zA-Z0-9_]+$/.test(userVal);
                    if (userFormatValid) {
                        if (fieldState.nma3.timer) {
                            clearTimeout(fieldState.nma3.timer);
                            fieldState.nma3.timer = null;
                        }
                        tugasCek.push(cekKetersediaanDatabase("nma3", "username", userVal));
                    } else {
                        validateUsername(true, false);
                    }
                }

                if (perluCekEmail) {
                    const mailFormatValid =
                        mailVal !== "" &&
                        mailVal.length <= 100 &&
                        /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(mailVal);
                    if (mailFormatValid) {
                        if (fieldState.mail.timer) {
                            clearTimeout(fieldState.mail.timer);
                            fieldState.mail.timer = null;
                        }
                        tugasCek.push(cekKetersediaanDatabase("mail", "email", mailVal));
                    } else {
                        validateEmail(true, false);
                    }
                }

                if (tugasCek.length > 0) {
                    await Promise.all(tugasCek);
                }

                // Jika seluruh kolom valid setelah pengecekan, kirim formulir dengan action=create
                if (
                    namaOk &&
                    tlpOk &&
                    pwdOk &&
                    confirmOk &&
                    fieldState.nma3.valid &&
                    fieldState.mail.valid
                ) {
                    const submitBtn = registerForm.querySelector('button[type="submit"][name="action"]');
                    bypassSubmitCheck = true;
                    if (typeof registerForm.requestSubmit === "function" && submitBtn) {
                        registerForm.requestSubmit(submitBtn);
                    } else {
                        const hiddenAction = document.createElement("input");
                        hiddenAction.type = "hidden";
                        hiddenAction.name = "action";
                        hiddenAction.value = "create";
                        registerForm.appendChild(hiddenAction);
                        registerForm.submit();
                    }
                    return;
                }
            }

            if (
                !namaOk ||
                !fieldState.nma3.valid ||
                !tlpOk ||
                !fieldState.mail.valid ||
                !pwdOk ||
                !confirmOk
            ) {
                e.preventDefault();
                const urutan = ["nma", "nma3", "tlp", "mail", "pwd1", "pwd2"];
                for (const key of urutan) {
                    if (!fieldState[key].valid && fieldElements[key]) {
                        fieldElements[key].focus();
                        break;
                    }
                }
            }
        });
    }

    function initPreservedRegistrationState() {
        Object.keys(fieldElements).forEach((key) => {
            const el = fieldElements[key];
            if (!el) return;

            const serverError = (el.dataset.serverError || "").trim();
            if (serverError !== "") {
                fieldState[key].touched = true;
                fieldState[key].valid = false;
                setFieldUI(key, "invalid", serverError);
                return;
            }

            // Untuk data non-sensitif yang dipertahankan setelah reload, langsung validasi ulang
            if (key !== "pwd1" && key !== "pwd2" && el.value.trim() !== "") {
                fieldState[key].touched = true;
                if (key === "nma") validateNama(true);
                if (key === "tlp") validateTelepon(true);
                if (key === "nma3") validateUsername(true, true);
                if (key === "mail") validateEmail(true, true);
            }
        });
    }

    initPreservedRegistrationState();


    // ==========================================
    // 7. MENAMPILKAN SWEETALERT DARI PHP
    // ==========================================

    function tampilAlert() {
        if (
            typeof dataAlert !== "undefined" &&
            typeof Swal !== "undefined"
        ) {
            Swal.fire({
                icon: dataAlert.icon,
                title: dataAlert.title,
                text: dataAlert.text,
                confirmButtonText: "Oke"
            });
        }
    }

    tampilAlert();

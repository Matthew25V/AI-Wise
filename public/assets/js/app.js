document.addEventListener('DOMContentLoaded', function () {
    const root = document.documentElement;

    // 1. Theme Switcher (Light / Dark) with OS preference fallback & localStorage persistence
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const applyTheme = function (theme, persist) {
        const clean = theme === 'dark' ? 'dark' : 'light';
        root.setAttribute('data-theme', clean);
        if (persist) {
            try { localStorage.setItem('aiwise_theme', clean); } catch (e) {}
        }
        if (themeToggleBtn) {
            themeToggleBtn.setAttribute('aria-label', clean === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
            themeToggleBtn.setAttribute('title', clean === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
        }
    };

    if (themeToggleBtn) {
        applyTheme(root.getAttribute('data-theme') || 'light', false);
        themeToggleBtn.addEventListener('click', function () {
            const current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark', true);
        });
    }

    if (window.matchMedia) {
        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        const onSystemThemeChange = function (e) {
            try {
                if (!localStorage.getItem('aiwise_theme')) {
                    applyTheme(e.matches ? 'dark' : 'light', false);
                }
            } catch (err) {}
        };
        if (mq.addEventListener) {
            mq.addEventListener('change', onSystemThemeChange);
        }
    }

    // 2. Accessibility Text-Size Preference (normal / large / xlarge)
    const a11yTrigger = document.getElementById('a11yMenuTrigger');
    const a11yDropdown = document.getElementById('a11yDropdown');
    const fontScaleBtns = document.querySelectorAll('[data-font-scale-choice]');

    const applyFontScale = function (scale, persist) {
        const valid = ['normal', 'large', 'xlarge'].includes(scale) ? scale : 'normal';
        root.setAttribute('data-font-scale', valid);
        if (persist) {
            try { localStorage.setItem('aiwise_font_scale', valid); } catch (e) {}
        }
        fontScaleBtns.forEach(function (btn) {
            const selected = btn.getAttribute('data-font-scale-choice') === valid;
            btn.classList.toggle('is-selected', selected);
            btn.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    };

    applyFontScale(root.getAttribute('data-font-scale') || 'normal', false);
    fontScaleBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFontScale(btn.getAttribute('data-font-scale-choice') || 'normal', true);
        });
    });

    // 3. Desktop Collapsible Sidebar (260px <-> 76px)
    const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');
    const updateCollapseIcon = function (collapsed) {
        if (!sidebarCollapseBtn) return;
        sidebarCollapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        sidebarCollapseBtn.setAttribute('aria-label', collapsed ? 'Expand navigation sidebar' : 'Collapse navigation sidebar');
        sidebarCollapseBtn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        const closeIcon = sidebarCollapseBtn.querySelector('.icon-collapse');
        const openIcon = sidebarCollapseBtn.querySelector('.icon-expand');
        if (closeIcon && openIcon) {
            closeIcon.style.display = collapsed ? 'none' : 'inline-flex';
            openIcon.style.display = collapsed ? 'inline-flex' : 'none';
        }
    };

    if (sidebarCollapseBtn) {
        updateCollapseIcon(root.getAttribute('data-sidebar-collapsed') === 'true');
        sidebarCollapseBtn.addEventListener('click', function () {
            const next = root.getAttribute('data-sidebar-collapsed') !== 'true';
            root.setAttribute('data-sidebar-collapsed', next ? 'true' : 'false');
            try { localStorage.setItem('aiwise_sidebar_collapsed', next ? 'true' : 'false'); } catch (e) {}
            updateCollapseIcon(next);
        });
    }

    // 4. Mobile Public Navigation & Authenticated Sidebar Drawer
    const pubToggle = document.getElementById('publicNavToggle');
    const pubLinks = document.getElementById('publicNavLinks');
    if (pubToggle && pubLinks) {
        pubToggle.addEventListener('click', function () {
            const open = pubLinks.classList.toggle('open');
            pubToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        pubLinks.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                pubLinks.classList.remove('open');
                pubToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarCloseMobile = document.getElementById('sidebarCloseMobile');
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const closeSidebar = function () {
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('open');
        if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'false');
    };
    if (sidebarToggle && sidebar && overlay) {
        sidebarToggle.addEventListener('click', function () {
            const isOpen = sidebar.classList.toggle('open');
            overlay.classList.toggle('open', isOpen);
            sidebarToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        overlay.addEventListener('click', closeSidebar);
        if (sidebarCloseMobile) {
            sidebarCloseMobile.addEventListener('click', closeSidebar);
        }
        sidebar.querySelectorAll('a.sidebar-link').forEach(function (link) {
            link.addEventListener('click', closeSidebar);
        });
    }

    // 5. Popover Menus (Account & Accessibility) with keyboard Escape closing
    const accTrigger = document.getElementById('accountMenuTrigger');
    const accDropdown = document.getElementById('accountDropdown');

    const closeAllPopovers = function () {
        if (accDropdown) accDropdown.classList.remove('open');
        if (accTrigger) accTrigger.setAttribute('aria-expanded', 'false');
        if (a11yDropdown) a11yDropdown.classList.remove('open');
        if (a11yTrigger) a11yTrigger.setAttribute('aria-expanded', 'false');
    };

    const bindPopover = function (trigger, menu) {
        if (!trigger || !menu) return;
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const willOpen = !menu.classList.contains('open');
            closeAllPopovers();
            if (willOpen) {
                menu.classList.add('open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    };

    bindPopover(accTrigger, accDropdown);
    bindPopover(a11yTrigger, a11yDropdown);

    document.addEventListener('click', function (e) {
        if (accDropdown && !accDropdown.contains(e.target) && e.target !== accTrigger) {
            accDropdown.classList.remove('open');
            if (accTrigger) accTrigger.setAttribute('aria-expanded', 'false');
        }
        if (a11yDropdown && !a11yDropdown.contains(e.target) && e.target !== a11yTrigger) {
            a11yDropdown.classList.remove('open');
            if (a11yTrigger) a11yTrigger.setAttribute('aria-expanded', 'false');
        }
    });

    // 6. Lesson Outline Mobile Drawer Toggle
    const lessonToggle = document.getElementById('lessonOutlineToggle');
    const lessonSidebar = document.getElementById('lessonSidebar');
    if (lessonToggle && lessonSidebar) {
        lessonToggle.addEventListener('click', function () {
            const open = lessonSidebar.classList.toggle('open');
            lessonToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // 7. Dismissible Flash Alerts
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    // 8. Reusable Confirmation Modal + Form Loading Guard
    const modal = document.getElementById('confirmModal');
    const modalTitle = document.getElementById('confirmModalTitle');
    const modalBody = document.getElementById('confirmModalBody');
    const modalConfirmBtn = document.getElementById('confirmModalAccept');
    const modalCancelBtn = document.getElementById('confirmModalCancel');
    const modalCloseBtn = document.getElementById('confirmModalClose');
    let pendingForm = null;
    let lastFocusedBeforeModal = null;

    const closeModal = function () {
        if (!modal) return;
        modal.classList.remove('open');
        pendingForm = null;
        if (lastFocusedBeforeModal && typeof lastFocusedBeforeModal.focus === 'function') {
            lastFocusedBeforeModal.focus();
        }
    };

    const setFormLoading = function (form) {
        const submitter = form.querySelector('button[type="submit"]:not([disabled])');
        if (submitter && !form.dataset.noLoading) {
            submitter.classList.add('is-loading');
        }
    };

    if (modal && modalConfirmBtn && modalCancelBtn) {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed === 'true') {
                    setFormLoading(form);
                    return;
                }
                e.preventDefault();
                pendingForm = form;
                lastFocusedBeforeModal = document.activeElement;
                if (modalTitle) {
                    modalTitle.textContent = form.dataset.confirmTitle || 'Confirm Action';
                }
                if (modalBody) {
                    modalBody.textContent = form.dataset.confirm || 'Are you sure you want to continue?';
                }
                modal.classList.add('open');
                modalCancelBtn.focus();
            });
        });

        modalConfirmBtn.addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                setFormLoading(pendingForm);
                pendingForm.submit();
            }
            modal.classList.remove('open');
        });

        modalCancelBtn.addEventListener('click', closeModal);
        if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
    }

    document.querySelectorAll('form:not([data-confirm])').forEach(function (form) {
        form.addEventListener('submit', function () {
            setFormLoading(form);
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllPopovers();
            closeSidebar();
            closeModal();
        }
    });

    // 9. Assessment Question Progress + Previous / Next Stepper
    const assessmentForm = document.getElementById('assessmentForm');
    if (assessmentForm) {
        const cards = Array.from(assessmentForm.querySelectorAll('.assessment-question-card'));
        const pills = Array.from(document.querySelectorAll('.assessment-pill'));
        const prevBtn = document.getElementById('assessmentPrevBtn');
        const nextBtn = document.getElementById('assessmentNextBtn');
        const viewAllBtn = document.getElementById('assessmentViewAllBtn');
        const currentIndicator = document.getElementById('assessmentCurrentLabel');
        const answeredCountLabel = document.getElementById('assessmentAnsweredLabel');
        const progressBarFill = document.getElementById('assessmentProgressFill');

        if (cards.length > 0) {
            let currentIdx = 0;
            let showAll = false;

            const isCardAnswered = function (card) {
                const radios = card.querySelectorAll('input[type="radio"]');
                if (radios.length > 0) {
                    return Array.from(radios).some(function (r) { return r.checked; });
                }
                const text = card.querySelector('input[type="text"]');
                return text ? text.value.trim().length > 0 : false;
            };

            const syncProgress = function () {
                let answered = 0;
                cards.forEach(function (card, idx) {
                    const done = isCardAnswered(card);
                    if (done) answered++;
                    if (pills[idx]) {
                        pills[idx].classList.toggle('is-answered', done);
                        pills[idx].classList.toggle('is-current', !showAll && idx === currentIdx);
                    }
                });
                if (answeredCountLabel) {
                    answeredCountLabel.textContent = answered + ' of ' + cards.length + ' answered';
                }
                if (progressBarFill) {
                    progressBarFill.style.width = ((answered / cards.length) * 100).toFixed(1) + '%';
                }
            };

            const renderStep = function () {
                cards.forEach(function (card, idx) {
                    card.classList.toggle('is-hidden', !showAll && idx !== currentIdx);
                });
                if (currentIndicator) {
                    currentIndicator.textContent = showAll
                        ? ('Viewing All ' + cards.length + ' Questions')
                        : ('Question ' + (currentIdx + 1) + ' of ' + cards.length);
                }
                if (prevBtn) prevBtn.disabled = showAll || currentIdx === 0;
                if (nextBtn) nextBtn.disabled = showAll || currentIdx === cards.length - 1;
                if (viewAllBtn) viewAllBtn.textContent = showAll ? 'Step-by-Step View' : 'View All Questions';
                syncProgress();
            };

            pills.forEach(function (pill, idx) {
                pill.addEventListener('click', function () {
                    showAll = false;
                    currentIdx = idx;
                    renderStep();
                });
            });

            if (prevBtn) {
                prevBtn.addEventListener('click', function () {
                    if (currentIdx > 0) {
                        currentIdx--;
                        renderStep();
                    }
                });
            }

            if (nextBtn) {
                nextBtn.addEventListener('click', function () {
                    if (currentIdx < cards.length - 1) {
                        currentIdx++;
                        renderStep();
                    }
                });
            }

            if (viewAllBtn) {
                viewAllBtn.addEventListener('click', function () {
                    showAll = !showAll;
                    renderStep();
                });
            }

            assessmentForm.addEventListener('change', syncProgress);
            assessmentForm.addEventListener('input', syncProgress);
            renderStep();
        }
    }

    // 10. File Upload Preview
    const fileInput = document.getElementById('activityFilesInput');
    const fileListPreview = document.getElementById('activityFilesPreview');
    if (fileInput && fileListPreview) {
        fileInput.addEventListener('change', function () {
            const files = Array.from(fileInput.files || []);
            if (files.length === 0) {
                fileListPreview.textContent = '';
                return;
            }
            const lines = files.map(function (f) {
                const mb = (f.size / (1024 * 1024)).toFixed(2);
                return f.name + ' (' + mb + ' MB)';
            });
            fileListPreview.textContent = 'Selected: ' + lines.join(' | ');
        });
    }

    // 11. Copy Temporary Password Helper
    document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(btn.dataset.copyTarget);
            if (!target) return;
            const text = target.textContent || target.value || '';
            if (navigator.clipboard && text) {
                navigator.clipboard.writeText(text.trim()).then(function () {
                    const orig = btn.textContent;
                    btn.textContent = 'Copied!';
                    setTimeout(function () { btn.textContent = orig; }, 1600);
                });
            }
        });
    });

    // 12. Password Visibility Toggle on Login Page
    const togglePwBtn = document.getElementById('togglePasswordBtn');
    const pwInput = document.getElementById('password');
    if (togglePwBtn && pwInput) {
        togglePwBtn.addEventListener('click', function () {
            const isHidden = pwInput.type === 'password';
            pwInput.type = isHidden ? 'text' : 'password';
            togglePwBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            togglePwBtn.setAttribute('title', isHidden ? 'Hide password' : 'Show password');
        });
    }

    // 13. Offline Prompt Quality Lab (C-T-C-F Analyzer + Privacy Red-Flag Scanner)
    const promptInput = document.getElementById('promptLabInput');
    if (promptInput) {
        const wordCountEl = document.getElementById('promptWordCount');
        const scoreBadge = document.getElementById('promptScoreBadge');
        const qualityLabel = document.getElementById('promptQualityLabel');
        const qualityBar = document.getElementById('promptQualityBar');
        const badgeCtx = document.getElementById('ctcfContext');
        const badgeTask = document.getElementById('ctcfTask');
        const badgeCons = document.getElementById('ctcfConstraints');
        const badgeFmt = document.getElementById('ctcfFormat');
        const privacyBox = document.getElementById('promptPrivacyBox');
        const shortcutWarn = document.getElementById('promptShortcutWarning');

        const setPill = function (el, ok) {
            if (!el) return;
            el.className = 'badge ' + (ok ? 'badge-green' : 'badge-gray');
            el.textContent = ok ? 'Present' : 'Missing';
        };

        const analyzePrompt = function () {
            const txt = promptInput.value.trim();
            const words = txt === '' ? 0 : txt.split(/\s+/).length;
            if (wordCountEl) wordCountEl.textContent = words + (words === 1 ? ' word' : ' words');

            const hasContext = /(grade\s*1[12]|tvl|ict|student|studying|project|context|role|php|mysql|html|css|python|javascript|lesson|module|for\s+my\s+)/i.test(txt);
            const hasTask = /(explain|compare|summarize|debug|trace|verify|review|outline|list|give\s+hints|help\s+me\s+understand|quiz\s+me|check)/i.test(txt);
            const hasConstraints = /(limit|max|at\s+most|word|words|simple|beginner|step-by-step|without\s+giving|do\s+not|don't|citation|verify|only|guardrail|constraint)/i.test(txt);
            const hasFormat = /(bullet|table|numbered|checklist|quiz|question|json|code\s+example|format|steps|headings)/i.test(txt);

            setPill(badgeCtx, hasContext);
            setPill(badgeTask, hasTask);
            setPill(badgeCons, hasConstraints);
            setPill(badgeFmt, hasFormat);

            const score = [hasContext, hasTask, hasConstraints, hasFormat].filter(Boolean).length;
            const pct = score * 25;
            if (scoreBadge) scoreBadge.textContent = score + ' / 4 Criteria';
            if (qualityBar) {
                qualityBar.style.width = pct + '%';
                qualityBar.className = 'progress-fill' + (score === 4 ? ' success' : '');
            }
            if (qualityLabel) {
                if (txt === '') qualityLabel.textContent = 'Start typing to analyze';
                else if (score === 4) qualityLabel.textContent = 'Strong C-T-C-F Prompt (' + pct + '%)';
                else if (score >= 2) qualityLabel.textContent = 'Developing Prompt (' + pct + '% — add missing parts)';
                else qualityLabel.textContent = 'Weak Prompt (' + pct + '% — too vague)';
            }

            // Privacy Red-Flag Check
            const piiFlags = [];
            if (/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/.test(txt)) piiFlags.push('Email address');
            if (/\b09\d{9}\b|\+639\d{9}/.test(txt)) piiFlags.push('Philippine mobile number');
            if (/\b\d{12}\b/.test(txt)) piiFlags.push('12-digit LRN / ID number');
            if (/(password|secret|api_key|\.env|db_pass|token\s*=)/i.test(txt)) piiFlags.push('Password or secret key');

            if (privacyBox) {
                if (piiFlags.length > 0) {
                    privacyBox.style.borderLeftColor = 'var(--danger)';
                    privacyBox.style.background = 'var(--danger-soft)';
                    privacyBox.innerHTML = '<strong>Privacy Red Flag Detected:</strong> Remove sensitive data before using external AI: <strong>' + piiFlags.join(', ') + '</strong>.';
                } else {
                    privacyBox.style.borderLeftColor = '';
                    privacyBox.style.background = '';
                    privacyBox.innerHTML = '<strong>Privacy Red-Flag Scanner:</strong> No sensitive personal data, passwords, LRNs, emails, or student records detected.';
                }
            }

            if (shortcutWarn) {
                const shortcut = /(write\s+my\s+(whole|entire)\s+|do\s+my\s+homework|complete\s+this\s+assignment\s+for\s+me|answer\s+everything)/i.test(txt);
                shortcutWarn.style.display = shortcut ? 'block' : 'none';
            }
        };

        promptInput.addEventListener('input', analyzePrompt);

        const weakBtn = document.getElementById('promptSampleWeak');
        const strongBtn = document.getElementById('promptSampleStrong');
        const clearBtn = document.getElementById('promptLabClear');
        if (weakBtn) {
            weakBtn.addEventListener('click', function () {
                promptInput.value = 'Write my whole PHP assignment for student maria@cmdi.edu.ph with password=secret123.';
                analyzePrompt();
            });
        }
        if (strongBtn) {
            strongBtn.addEventListener('click', function () {
                promptInput.value = 'Context: I am a Grade 11 TVL-ICT student studying PHP PDO prepared statements. Task: Explain how bindValue prevents SQL injection in my login query. Constraint: Limit your answer to 150 words using beginner-friendly language and do not rewrite my entire app. Format: Use 4 bullet points plus 1 self-check quiz question at the end.';
                analyzePrompt();
            });
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                promptInput.value = '';
                analyzePrompt();
            });
        }
        analyzePrompt();
    }

    // 14. Module 3 Interactive "Click-to-Spot Hallucinations" Passage Highlighter
    const detectiveBox = document.getElementById('hallucinationDetective');
    if (detectiveBox) {
        const tokens = detectiveBox.querySelectorAll('.claim-token');
        const checkBtn = document.getElementById('checkHallucinationHighlights');
        const resetBtn = document.getElementById('resetHallucinationHighlights');
        const feedbackEl = document.getElementById('hallucinationFeedback');
        const writtenArea = document.getElementById('written_explanation');

        tokens.forEach(function (tok) {
            tok.addEventListener('click', function () {
                const pressed = tok.classList.toggle('is-flagged');
                tok.setAttribute('aria-pressed', pressed ? 'true' : 'false');
            });
        });

        if (checkBtn && feedbackEl) {
            checkBtn.addEventListener('click', function () {
                let hits = 0;
                let falsePos = 0;
                const foundNotes = [];
                tokens.forEach(function (tok) {
                    const isError = tok.dataset.isError === '1';
                    const flagged = tok.classList.contains('is-flagged');
                    if (isError && flagged) {
                        hits++;
                        foundNotes.push(tok.dataset.reason || tok.textContent.trim());
                    } else if (!isError && flagged) {
                        falsePos++;
                    }
                });
                feedbackEl.style.display = 'block';
                feedbackEl.innerHTML = '<strong>Detective Check:</strong> You flagged <strong>' + hits + ' of 3</strong> suspicious AI claims' +
                    (falsePos > 0 ? ' (with ' + falsePos + ' accurate claim marked suspicious—re-read carefully).' : '.') +
                    (foundNotes.length > 0 ? '<br><span class="text-small">' + foundNotes.join(' &bull; ') + '</span>' : '');

                if (writtenArea && foundNotes.length > 0 && writtenArea.value.trim() === '') {
                    writtenArea.value = 'Suspicious AI Claims Flagged:\n- ' + foundNotes.join('\n- ') + '\n\nVerification Plan:\n';
                }
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                tokens.forEach(function (tok) {
                    tok.classList.remove('is-flagged');
                    tok.setAttribute('aria-pressed', 'false');
                });
                if (feedbackEl) feedbackEl.style.display = 'none';
            });
        }
    }

    // 15. Teacher/Admin Structured Rubric -> Feedback Insertion Helper
    const insertRubricBtn = document.getElementById('insertRubricFeedbackBtn');
    const feedbackBox = document.getElementById('feedback');
    if (insertRubricBtn && feedbackBox) {
        insertRubricBtn.addEventListener('click', function () {
            const labels = {
                accuracy: 'Technical Accuracy',
                verification: 'Verification Evidence',
                reflection: 'Originality & Reflection',
                ethics: 'Responsible AI & Privacy'
            };
            const lines = [];
            Object.keys(labels).forEach(function (k) {
                const checked = document.querySelector('input[name="rubric[' + k + ']"]:checked');
                if (checked) {
                    lines.push(labels[k] + ': ' + checked.value);
                }
            });
            if (lines.length === 0) return;
            const summary = 'Rubric Assessment — ' + lines.join(' | ');
            feedbackBox.value = feedbackBox.value.trim() ? (feedbackBox.value.trim() + '\n\n' + summary) : summary;
            feedbackBox.focus();
        });
    }
});

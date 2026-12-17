/**
 * Student Ranking System - Interactive Frontend Logic
 * Cascading Dropdowns & Mark Entry Controller
 */

document.addEventListener('DOMContentLoaded', function () {
    
    // =========================================================================
    // Cascading Dropdowns for Mark Entry (Teacher Portal)
    // =========================================================================
    const classSelect = document.getElementById('entry_class_id');
    const subjectSelect = document.getElementById('entry_subject_id');
    const studentSelect = document.getElementById('entry_student_id');
    const marksInput = document.getElementById('entry_marks_obtained');
    const remarksInput = document.getElementById('entry_remarks');
    const markInfoBox = document.getElementById('existing_mark_info');
    const submitBtn = document.getElementById('submit_mark_btn');

    if (classSelect && subjectSelect && studentSelect) {

        // 1. When Class changes -> Fetch Subjects for this class
        classSelect.addEventListener('change', function () {
            const classId = this.value;
            
            // Reset downstreams
            subjectSelect.innerHTML = '<option value="">-- Loading Subjects... --</option>';
            studentSelect.innerHTML = '<option value="">-- Select Subject First --</option>';
            subjectSelect.disabled = true;
            studentSelect.disabled = true;
            resetMarkInputs();

            if (!classId) {
                subjectSelect.innerHTML = '<option value="">-- Select Class First --</option>';
                return;
            }

            fetch(`../api/get_subjects.php?class_id=${encodeURIComponent(classId)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.subjects.length > 0) {
                        let html = '<option value="">-- Choose Subject --</option>';
                        data.subjects.forEach(sub => {
                            html += `<option value="${sub.id}" data-max="${sub.max_marks}">${sub.subject_code} - ${sub.subject_name} (Max: ${sub.max_marks})</option>`;
                        });
                        subjectSelect.innerHTML = html;
                        subjectSelect.disabled = false;
                    } else {
                        subjectSelect.innerHTML = '<option value="">No subjects assigned for this class</option>';
                    }
                })
                .catch(err => {
                    console.error('Error fetching subjects:', err);
                    subjectSelect.innerHTML = '<option value="">Failed to load subjects</option>';
                });
        });

        // 2. When Subject changes -> Fetch Students for this class
        subjectSelect.addEventListener('change', function () {
            const classId = classSelect.value;
            const subjectId = this.value;

            studentSelect.innerHTML = '<option value="">-- Loading Students... --</option>';
            studentSelect.disabled = true;
            resetMarkInputs();

            if (!subjectId || !classId) {
                studentSelect.innerHTML = '<option value="">-- Select Subject First --</option>';
                return;
            }

            // Update max mark hint if element exists
            const selectedOpt = subjectSelect.options[subjectSelect.selectedIndex];
            const maxMarks = selectedOpt.getAttribute('data-max') || 100;
            const maxHint = document.getElementById('max_marks_hint');
            if (maxHint) {
                maxHint.textContent = `Maximum marks for this subject: ${maxMarks}`;
            }
            if (marksInput) {
                marksInput.max = maxMarks;
            }

            fetch(`../api/get_students.php?class_id=${encodeURIComponent(classId)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.students.length > 0) {
                        let html = '<option value="">-- Choose Student --</option>';
                        data.students.forEach(st => {
                            html += `<option value="${st.id}">[${st.roll_no}] ${st.name}</option>`;
                        });
                        studentSelect.innerHTML = html;
                        studentSelect.disabled = false;
                    } else {
                        studentSelect.innerHTML = '<option value="">No students found in this class</option>';
                    }
                })
                .catch(err => {
                    console.error('Error fetching students:', err);
                    studentSelect.innerHTML = '<option value="">Failed to load students</option>';
                });
        });

        // 3. When Student changes -> Check if mark already exists
        studentSelect.addEventListener('change', function () {
            const studentId = this.value;
            const subjectId = subjectSelect.value;

            resetMarkInputs();

            if (!studentId || !subjectId) {
                return;
            }

            fetch(`../api/get_mark.php?student_id=${encodeURIComponent(studentId)}&subject_id=${encodeURIComponent(subjectId)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.exists) {
                        // Existing mark found! Auto-populate for updating
                        if (marksInput) marksInput.value = data.marks_obtained;
                        if (remarksInput) remarksInput.value = data.remarks || '';
                        if (submitBtn) submitBtn.textContent = 'Update Mark';
                        if (markInfoBox) {
                            markInfoBox.style.display = 'block';
                            markInfoBox.innerHTML = `<strong>Note:</strong> A mark of <strong>${data.marks_obtained}</strong> was previously recorded by <em>${data.entered_by}</em>. Submitting will update it.`;
                        }
                    } else {
                        // No mark exists yet
                        if (submitBtn) submitBtn.textContent = 'Save Mark';
                        if (markInfoBox) {
                            markInfoBox.style.display = 'none';
                        }
                    }
                })
                .catch(err => console.error('Error checking mark:', err));
        });

        function resetMarkInputs() {
            if (marksInput) marksInput.value = '';
            if (remarksInput) remarksInput.value = '';
            if (submitBtn) submitBtn.textContent = 'Save Mark';
            if (markInfoBox) markInfoBox.style.display = 'none';
        }
    }

    // =========================================================================
    // Generic Delete Confirmation Helper
    // =========================================================================
    const deleteButtons = document.querySelectorAll('.btn-confirm-delete');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            const item = this.getAttribute('data-item') || 'this item';
            if (!confirm(`Are you sure you want to delete ${item}? This action cannot be undone.`)) {
                e.preventDefault();
            }
        });
    });

    // =========================================================================
    // Password match validation helper
    // =========================================================================
    const pwdForm = document.getElementById('change_pwd_form');
    if (pwdForm) {
        pwdForm.addEventListener('submit', function (e) {
            const newPwd = document.getElementById('new_password').value;
            const confPwd = document.getElementById('confirm_password').value;

            if (newPwd.length < 6) {
                alert('Password must be at least 6 characters long.');
                e.preventDefault();
                return;
            }

            if (newPwd !== confPwd) {
                alert('New password and Confirm password do not match.');
                e.preventDefault();
                return;
            }
        });
    }

});

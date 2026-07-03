var app = angular.module("collabNotesApp", []);

app.directive("fileModel", ["$parse", function($parse) {
  return {
    restrict: "A",
    link: function(scope, element, attrs) {
      var model = $parse(attrs.fileModel);
      element.bind("change", function() {
        scope.$apply(function() {
          model.assign(scope, element[0].files[0]);
        });
      });
    }
  };
}]);

app.controller("NotesController", function($scope, $http, $sce, $document, $interval) {
  $scope.semesters = [1, 2, 3, 4, 5, 6, 7, 8];
  $scope.browseLevel = "semesters";
  $scope.selectedSemester = null;
  $scope.selectedSubject = null;
  $scope.selectedSection = null;
  $scope.subjects = [];
  $scope.sections = [];
  $scope.materials = [];
  $scope.notes = [];
  $scope.searchQuery = "";
  $scope.searchActive = false;
  $scope.topLiked = [];
  $scope.topDownloaded = [];
  $scope.previewNote = null;
  $scope.previewUrl = null;
  $scope.auth = { authenticated: false, email: "", password: "", user: null };
  $scope.view = "landing";
  $scope.appTab = "home";
  $scope.userMenuOpen = false;
  $scope.activeNote = null;
  $scope.comments = [];
  $scope.newComment = { username: "", content: "" };
  $scope.commentsOpen = false;
  $scope.qaOpen = false;
  $scope.qaNote = null;
  $scope.questions = [];
  $scope.qaUserName = "";
  $scope.userAnswers = {};
  $scope.discussions = [];
  $scope.activeDiscussion = null;
  $scope.discussionMessages = [];
  $scope.newDiscussionMsg = "";
  $scope.adminForm = {
    semester_number: 1,
    subject_name: "",
    section_subject_id: "",
    section_name: "",
    upload_section_id: "",
    upload_file: null,
    discussion_title: "",
    discussion_semester: ""
  };
  $scope.adminSubjects = [];
  $scope.adminSections = [];
  $scope.allSections = [];
  $scope.adminUsers = [];
  $scope.adminUserSearch = "";

  $scope.allSubjects = [];
  $scope.addSubjectSem = null;
  $scope.subjectForm = { name: "" };
  $scope.showAddSection = false;
  $scope.sectionForm = { name: "" };

  $scope.isAdmin = function() {
    return $scope.auth.user && $scope.auth.user.role === "admin";
  };

  $scope.goTo = function(view) { $scope.view = view; };

  $scope.showTab = function(tab) {
    $scope.appTab = tab;
    if (tab === "home") {
      $scope.resetBrowse();
    } else if (tab === "discussions") {
      $scope.loadDiscussions();
    } else if (tab === "top") {
      $scope.loadNotes();
    } else if (tab === "admin" && $scope.isAdmin()) {
      $scope.loadAdminData();
    }
  };

  $scope.toggleUserMenu = function() {
    $scope.userMenuOpen = !$scope.userMenuOpen;
  };

  $scope.resetBrowse = function() {
    $scope.browseLevel = "semesters";
    $scope.selectedSemester = null;
    $scope.selectedSubject = null;
    $scope.selectedSection = null;
    $scope.sections = [];
    $scope.materials = [];
    $scope.cancelAddSubject();
    $scope.cancelAddSection();
    $scope.loadAllSubjects();
  };

  $scope.loadAllSubjects = function() {
    return $http.get("../api/subjects_list.php").then(function(res) {
      $scope.allSubjects = (res.data && res.data.subjects) || [];
      $scope.adminSubjects = $scope.allSubjects;
      return $http.get("../api/sections_list.php");
    }).then(function(res) {
      if (res && res.data) {
        $scope.allSections = res.data.sections || [];
      }
    });
  };

  $scope.subjectsBySemester = function(sem) {
    return ($scope.allSubjects || []).filter(function(s) {
      return parseInt(s.semester_number, 10) === sem;
    });
  };

  $scope.sectionCountForSubject = function(subjectId) {
    return ($scope.allSections || []).filter(function(sec) {
      return parseInt(sec.subject_id, 10) === parseInt(subjectId, 10);
    }).length;
  };

  $scope.sectionPreviewsForSemester = function(sem) {
    var items = ($scope.allSections || []).filter(function(sec) {
      return parseInt(sec.semester_number, 10) === sem;
    });
    if (items.length) {
      return items.slice(0, 8).map(function(sec) {
        return { label: sec.name, sub: sec.subject_name };
      });
    }
    return [
      { label: "Assignments", sub: "" },
      { label: "PPTs", sub: "" },
      { label: "PYQs", sub: "" },
      { label: "Notes", sub: "" },
      { label: "Labs", sub: "" }
    ];
  };

  $scope.openSemester = function(sem) {
    $scope.selectedSemester = sem;
    $scope.browseLevel = "subjects";
    $scope.cancelAddSubject();
    $scope.cancelAddSection();
  };

  $scope.toggleAddSubject = function(sem, $event) {
    if ($event) $event.stopPropagation();
    if ($scope.addSubjectSem === sem) {
      $scope.cancelAddSubject();
    } else {
      $scope.addSubjectSem = sem;
      $scope.subjectForm.name = "";
    }
  };

  $scope.cancelAddSubject = function() {
    $scope.addSubjectSem = null;
    $scope.subjectForm.name = "";
  };

  $scope.createSubjectForSemester = function(sem) {
    var name = ($scope.subjectForm.name || "").trim();
    if (!name) { alert("Enter a subject name"); return; }
    $http.post("../api/subjects_manage.php", {
      action: "create",
      semester_number: sem,
      name: name
    }).then(function(res) {
      if (res.data && res.data.success) {
        $scope.cancelAddSubject();
        $scope.loadAllSubjects();
      } else {
        alert(res.data.error || "Could not create subject");
      }
    });
  };

  $scope.toggleAddSection = function($event) {
    if ($event) $event.stopPropagation();
    $scope.showAddSection = !$scope.showAddSection;
    $scope.sectionForm.name = "";
  };

  $scope.cancelAddSection = function() {
    $scope.showAddSection = false;
    $scope.sectionForm.name = "";
  };

  $scope.createSectionForSubject = function() {
    if (!$scope.selectedSubject) return;
    var name = ($scope.sectionForm.name || "").trim();
    if (!name) { alert("Enter a section name"); return; }
    $http.post("../api/sections_manage.php", {
      action: "create",
      subject_id: $scope.selectedSubject.id,
      name: name
    }).then(function(res) {
      if (res.data && res.data.success) {
        $scope.cancelAddSection();
        $http.get("../api/sections_list.php", { params: { subject_id: $scope.selectedSubject.id } })
          .then(function(r) {
            $scope.sections = (r.data && r.data.sections) || [];
          });
        $http.get("../api/sections_list.php").then(function(r) {
          $scope.allSections = (r.data && r.data.sections) || [];
        });
      } else {
        alert(res.data.error || "Could not create section");
      }
    });
  };

  $scope.deleteSectionFromView = function(sec, $event) {
    if ($event) $event.stopPropagation();
    if (!confirm('Delete section "' + sec.name + '"?')) return;
    $http.post("../api/sections_manage.php", { action: "delete", id: sec.id }).then(function(res) {
      if (res.data && res.data.success) {
        $scope.sections = $scope.sections.filter(function(s) { return s.id !== sec.id; });
        $http.get("../api/sections_list.php").then(function(r) {
          $scope.allSections = (r.data && r.data.sections) || [];
        });
        if ($scope.selectedSection && $scope.selectedSection.id === sec.id) {
          $scope.selectedSection = null;
          $scope.browseLevel = "sections";
          $scope.materials = [];
        }
      }
    });
  };

  $scope.deleteSubjectFromHome = function(subject, $event) {
    if ($event) $event.stopPropagation();
    if (!confirm('Delete "' + subject.name + '" and all its sections?')) return;
    $http.post("../api/subjects_manage.php", { action: "delete", id: subject.id }).then(function(res) {
      if (res.data && res.data.success) {
        $scope.loadAllSubjects();
        if ($scope.selectedSubject && $scope.selectedSubject.id === subject.id) {
          $scope.browseLevel = "subjects";
          $scope.selectedSubject = null;
        }
      }
    });
  };

  $scope.openSubject = function(subject) {
    $scope.selectedSubject = subject;
    $scope.selectedSemester = parseInt(subject.semester_number, 10);
    $scope.browseLevel = "sections";
    $scope.cancelAddSection();
    $http.get("../api/sections_list.php", { params: { subject_id: subject.id } }).then(function(res) {
      $scope.sections = (res.data && res.data.sections) || [];
    });
  };

  $scope.openSection = function(section) {
    $scope.selectedSection = section;
    $scope.browseLevel = "materials";
    $scope.loadMaterials(section.id);
  };

  $scope.loadMaterials = function(sectionId) {
    $http.get("../api/materials_list.php", { params: { section_id: sectionId } }).then(function(res) {
      $scope.materials = (res.data && res.data.materials) || [];
    });
  };

  $scope.browseBack = function() {
    if ($scope.browseLevel === "materials") {
      $scope.browseLevel = "sections";
      $scope.selectedSection = null;
      $scope.materials = [];
    } else if ($scope.browseLevel === "sections") {
      $scope.browseLevel = "subjects";
      $scope.selectedSubject = null;
      $scope.sections = [];
      $scope.cancelAddSection();
    } else if ($scope.browseLevel === "subjects") {
      $scope.browseLevel = "semesters";
      $scope.selectedSemester = null;
      $scope.cancelAddSubject();
    }
  };

  $scope.breadcrumb = function() {
    var parts = [];
    if ($scope.selectedSemester) parts.push("SEM " + $scope.selectedSemester);
    if ($scope.selectedSubject) parts.push($scope.selectedSubject.name);
    if ($scope.selectedSection) parts.push($scope.selectedSection.name);
    return parts.join(" › ");
  };

  // Comments
  $scope.openComments = function(note) {
    $scope.activeNote = note;
    $scope.commentsOpen = true;
    $scope.newComment.username = ($scope.auth.user && $scope.auth.user.name) || "";
    $scope.loadComments();
  };
  $scope.closeComments = function() { $scope.commentsOpen = false; };
  $scope.loadComments = function() {
    if (!$scope.activeNote) return;
    $http.get("../api/comments_list.php", { params: { note_id: $scope.activeNote.id } })
      .then(function(res) { $scope.comments = (res.data && res.data.comments) || []; });
  };
  $scope.addComment = function() {
    if (!$scope.activeNote || !$scope.newComment.content) return;
    var payload = {
      note_id: $scope.activeNote.id,
      username: $scope.newComment.username || $scope.auth.user.name,
      content: $scope.newComment.content
    };
    $http.post("../api/comments_add.php", payload).then(function(res) {
      if (res.data && res.data.success) {
        $scope.newComment.content = "";
        $scope.loadComments();
        if (res.data.filtered) alert("Some words were filtered for community guidelines.");
      }
    });
  };

  // Q&A
  $scope.openQA = function(note) {
    $scope.qaNote = note;
    $scope.qaOpen = true;
    $scope.questions = [];
    $scope.userAnswers = {};
    $scope.qaUserName = ($scope.auth.user && $scope.auth.user.name) || "";
    $scope.loadQuestions(note);
  };
  $scope.closeQA = function() {
    $scope.qaOpen = false;
    $scope.qaNote = null;
  };
  $scope.loadQuestions = function(note) {
    var n = note || $scope.qaNote;
    if (!n) return;
    $http.get("../api/getQuestions.php", { params: { note_id: n.id } }).then(function(res) {
      $scope.questions = (res.data && res.data.questions) || [];
    });
  };
  $scope.generateQuestions = function(note) {
    var n = note || $scope.qaNote;
    if (!n) return;
    if (!confirm("Generate practice questions from this PDF using AI?")) return;
    $http.post("../api/generateQuestions.php", { note_id: n.id }).then(function(res) {
      if (res.data && res.data.success) {
        $scope.questions = res.data.questions || [];
      } else {
        alert(res.data.error || "Failed to generate questions");
      }
    });
  };
  $scope.answerQuestion = function(question) {
    var name = $scope.qaUserName || ($scope.auth.user && $scope.auth.user.name) || "Student";
    var text = $scope.userAnswers[question.id] || "";
    if (!text) { alert("Please type your answer"); return; }
    $http.post("../api/answerQuestion.php", {
      question_id: question.id,
      user_name: name,
      answer_text: text
    }).then(function(res) {
      if (!res.data || !res.data.success) {
        alert(res.data.error || "Failed to submit answer");
        return;
      }
      if (res.data.is_correct) {
        question.feedback = res.data.feedback || "Correct!";
        question.feedbackClass = "feedback-success";
        question.is_correct = true;
        question.showAnswer = false;
      } else if (res.data.retry) {
        question.feedback = res.data.feedback || "Try again";
        question.feedbackClass = "feedback-error";
        question.showAnswer = false;
      } else if (res.data.correct_answer) {
        question.feedback = res.data.feedback || "Correct answer shown below.";
        question.feedbackClass = "feedback-info";
        question.showAnswer = true;
        question.correct_answer = res.data.correct_answer;
      }
    });
  };

  // Discussions
  $scope.loadDiscussions = function() {
    $http.get("../api/discussions_list.php").then(function(res) {
      $scope.discussions = (res.data && res.data.discussions) || [];
      if (!$scope.activeDiscussion && $scope.discussions.length) {
        $scope.selectDiscussion($scope.discussions[0]);
      }
    });
  };
  $scope.selectDiscussion = function(d) {
    $scope.activeDiscussion = d;
    $scope.loadDiscussionMessages();
  };
  $scope.loadDiscussionMessages = function() {
    if (!$scope.activeDiscussion) return;
    $http.get("../api/discussion_messages_list.php", {
      params: { discussion_id: $scope.activeDiscussion.id }
    }).then(function(res) {
      $scope.discussionMessages = (res.data && res.data.messages) || [];
    });
  };
  $scope.postDiscussionMessage = function() {
    if (!$scope.activeDiscussion || !$scope.newDiscussionMsg.trim()) return;
    $http.post("../api/discussion_messages_add.php", {
      discussion_id: $scope.activeDiscussion.id,
      username: $scope.auth.user.name,
      content: $scope.newDiscussionMsg
    }).then(function(res) {
      if (res.data && res.data.success) {
        $scope.newDiscussionMsg = "";
        $scope.loadDiscussionMessages();
        if (res.data.filtered) alert("Some words were filtered for community guidelines.");
      }
    });
  };

  // Admin
  $scope.loadAdminData = function() {
    $scope.loadAllSubjects();
    $http.get("../api/sections_list.php").then(function(res) {
      $scope.allSections = (res.data && res.data.sections) || [];
    });
    $scope.loadAdminUsers();
  };

  $scope.loadAdminUsers = function() {
    $http.get("../api/users_list.php").then(function(res) {
      $scope.adminUsers = (res.data && res.data.users) || [];
    });
  };

  $scope.adminBannedCount = function() {
    return ($scope.adminUsers || []).filter(function(u) { return u.status === "banned"; }).length;
  };

  $scope.adminUserFilter = function(u) {
    var q = ($scope.adminUserSearch || "").toLowerCase();
    if (!q) return true;
    return (u.name || "").toLowerCase().indexOf(q) !== -1 ||
           (u.email || "").toLowerCase().indexOf(q) !== -1;
  };

  $scope.adminBanUser = function(user) {
    if (!confirm('Ban "' + user.name + '"? They will not be able to log in.')) return;
    $http.post("../api/users_manage.php", { action: "ban", user_id: user.id }).then(function(res) {
      if (res.data && res.data.success) {
        user.status = "banned";
      } else {
        alert(res.data.error || "Failed to ban user");
      }
    });
  };

  $scope.adminUnbanUser = function(user) {
    $http.post("../api/users_manage.php", { action: "unban", user_id: user.id }).then(function(res) {
      if (res.data && res.data.success) {
        user.status = "active";
      } else {
        alert(res.data.error || "Failed to unban user");
      }
    });
  };

  $scope.adminDeleteUser = function(user) {
    if (!confirm('Permanently delete "' + user.name + '"? This cannot be undone.')) return;
    $http.post("../api/users_manage.php", { action: "delete", user_id: user.id }).then(function(res) {
      if (res.data && res.data.success) {
        $scope.adminUsers = $scope.adminUsers.filter(function(u) { return u.id !== user.id; });
      } else {
        alert(res.data.error || "Failed to delete user");
      }
    });
  };
  $scope.loadAdminSections = function(subjectId) {
    if (!subjectId) { $scope.adminSections = []; return; }
    $http.get("../api/sections_list.php", { params: { subject_id: subjectId } }).then(function(res) {
      $scope.adminSections = (res.data && res.data.sections) || [];
    });
  };
  $scope.adminCreateSubject = function() {
    $http.post("../api/subjects_manage.php", {
      action: "create",
      semester_number: $scope.adminForm.semester_number,
      name: $scope.adminForm.subject_name
    }).then(function(res) {
      if (res.data.success) {
        $scope.adminForm.subject_name = "";
        $scope.loadAdminData();
        alert("Subject created");
      } else {
        alert(res.data.error || "Failed");
      }
    });
  };
  $scope.adminDeleteSubject = function(id) {
    if (!confirm("Delete this subject and all its sections?")) return;
    $http.post("../api/subjects_manage.php", { action: "delete", id: id }).then(function() {
      $scope.loadAdminData();
    });
  };
  $scope.adminCreateSection = function() {
    $http.post("../api/sections_manage.php", {
      action: "create",
      subject_id: $scope.adminForm.section_subject_id,
      name: $scope.adminForm.section_name
    }).then(function(res) {
      if (res.data.success) {
        $scope.adminForm.section_name = "";
        $scope.loadAdminSections($scope.adminForm.section_subject_id);
        $http.get("../api/sections_list.php").then(function(r) {
          $scope.allSections = (r.data && r.data.sections) || [];
        });
        alert("Section created");
      } else {
        alert(res.data.error || "Failed");
      }
    });
  };
  $scope.adminDeleteSection = function(id) {
    if (!confirm("Delete this section?")) return;
    $http.post("../api/sections_manage.php", { action: "delete", id: id }).then(function() {
      $scope.loadAdminSections($scope.adminForm.section_subject_id);
    });
  };
  $scope.adminUploadMaterial = function() {
    if (!$scope.adminForm.upload_section_id || !$scope.adminForm.upload_file) {
      alert("Select section and PDF file");
      return;
    }
    var fd = new FormData();
    fd.append("section_id", $scope.adminForm.upload_section_id);
    fd.append("pdf", $scope.adminForm.upload_file);
    $http.post("../api/admin_upload.php", fd, { headers: { "Content-Type": undefined } })
      .then(function(res) {
        if (res.data.success) {
          alert("Material uploaded");
          $scope.adminForm.upload_file = null;
        } else {
          alert(res.data.error || "Upload failed");
        }
      });
  };
  $scope.adminCreateDiscussion = function() {
    $http.post("../api/discussions_manage.php", {
      action: "create",
      title: $scope.adminForm.discussion_title,
      semester_number: $scope.adminForm.discussion_semester || null
    }).then(function(res) {
      if (res.data.success) {
        $scope.adminForm.discussion_title = "";
        $scope.loadDiscussions();
        alert("Discussion room created");
      }
    });
  };

  $scope.displayName = function(filename) {
    if (!filename || typeof filename !== "string") return filename;
    var name = filename.replace(/^\d+_/, "");
    var lastDot = name.lastIndexOf(".");
    if (lastDot > 0) name = name.substring(0, lastDot);
    return name;
  };

  $scope.notesFilter = function(note) {
    if (!$scope.searchActive || !$scope.searchQuery) return true;
    var q = ($scope.searchQuery || "").toLowerCase();
    var uploader = (note.uploader || "").toLowerCase();
    var filename = (note.filename || "").toLowerCase();
    var display = ($scope.displayName(note.filename) || "").toLowerCase();
    return uploader.indexOf(q) !== -1 || filename.indexOf(q) !== -1 || display.indexOf(q) !== -1;
  };

  $scope.checkSession = function() {
    return $http.get("../api/me.php").then(function(res) {
      if (res.data && res.data.banned) {
        $scope.auth = { authenticated: false, email: "", password: "", user: null };
        alert("Your account has been banned. Contact an administrator.");
        return false;
      }
      $scope.auth.authenticated = !!res.data.authenticated;
      $scope.auth.user = res.data.user || null;
      return $scope.auth.authenticated;
    });
  };

  $scope.login = function() {
    if (!$scope.auth.email || !$scope.auth.password) {
      alert("Enter email and password");
      return;
    }
    $http.post("../api/login.php", { email: $scope.auth.email, password: $scope.auth.password })
      .then(function(res) {
        if (res.data && res.data.success) {
          $scope.auth.authenticated = true;
          $scope.auth.user = res.data.user;
          $scope.view = "app";
          $scope.appTab = "home";
          $scope.resetBrowse();
          $scope.loadNotes();
          $scope.loadAllSubjects();
        } else {
          alert(res.data.error || "Login failed");
        }
      });
  };

  $scope.logout = function() {
    $http.post("../api/logout.php", {}).then(function() {
      $scope.auth = { authenticated: false, email: "", password: "", user: null };
      $scope.view = "landing";
      $scope.resetBrowse();
    });
  };

  $scope.loadNotes = function() {
    $http.get("../api/list.php").then(function(response) {
      $scope.notes = response.data || [];
      var byLikes = $scope.notes.slice().sort(function(a, b) { return (b.votes || 0) - (a.votes || 0); });
      var byDownloads = $scope.notes.slice().sort(function(a, b) { return (b.downloads || 0) - (a.downloads || 0); });
      $scope.topLiked = byLikes.slice(0, 10);
      $scope.topDownloaded = byDownloads.slice(0, 10);
    });
  };

  $scope.voteNote = function(note) {
    $http.post("../api/vote.php", { id: note.id }, { headers: { "Content-Type": "application/json" } })
      .then(function(res) {
        if (res.data.success) note.votes = res.data.votes;
      });
  };

  $scope.openPreview = function(note) {
    $scope.previewNote = note;
    $scope.previewUrl = $sce.trustAsResourceUrl("../uploads/" + note.filename);
  };
  $scope.closePreview = function() {
    $scope.previewNote = null;
    $scope.previewUrl = null;
  };

  $scope.downloadNote = function(note) {
    if (!note || !note.id) return;
    var iframe = document.createElement("iframe");
    iframe.style.display = "none";
    iframe.src = "../api/download.php?id=" + encodeURIComponent(note.id);
    document.body.appendChild(iframe);
    note.downloads = (note.downloads || 0) + 1;
    setTimeout(function() { document.body.removeChild(iframe); }, 60000);
  };

  // Poll discussion messages while tab is open
  var discussionPoll = $interval(function() {
    if ($scope.appTab === "discussions" && $scope.activeDiscussion) {
      $scope.loadDiscussionMessages();
    }
  }, 8000);
  $scope.$on("$destroy", function() { $interval.cancel(discussionPoll); });

  $scope.checkSession().then(function(isAuthed) {
    if (isAuthed) {
      $scope.view = "app";
      $scope.loadNotes();
      $scope.loadAllSubjects();
    }
  });
});

(() => {
  const previewImages = document.querySelectorAll(
    ".profile-picture-card__image, .resident-sidebar__avatar"
  );
  const choices = document.querySelectorAll(
    'input[name="profile_avatar"][data-avatar-preview]'
  );

  const previewAvatar = (choice) => {
    if (!choice || !choice.checked) return;
    previewImages.forEach((image) => {
      image.src = choice.dataset.avatarPreview;
    });
  };

  choices.forEach((choice) => {
    choice.addEventListener("change", () => previewAvatar(choice));
  });
  previewAvatar(document.querySelector('input[name="profile_avatar"]:checked'));

  document.querySelectorAll(".profile-message").forEach((message) => {
    const closeButton = message.querySelector(".profile-message__close");
    if (!closeButton) return;

    closeButton.addEventListener("click", () => {
      message.classList.add("is-dismissing");
      window.setTimeout(() => message.remove(), 200);
    });

    if (message.classList.contains("profile-message--success")) {
      window.setTimeout(() => {
        if (!message.isConnected) return;
        message.classList.add("is-dismissing");
        window.setTimeout(() => message.remove(), 200);
      }, 7000);
    }
  });
})();

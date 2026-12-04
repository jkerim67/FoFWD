# AI Log

## Milestone 1

### Tools and tasks

- GitHub Copilot (Agent mode, default model): created the footer in index.html.

  Prompt: "Add a footer to index.html with three columns: About, Links and Contact.

  Use Bootstrap 5 classes only, no custom CSS. Do not change anything else."

  Kept the layout, rewrote the contact links myself.

### Where the AI was wrong

1. It also changed the navbar, which I did not ask for. I noticed it in the diff,

   clicked Undo and added "Do not change anything else" to the prompt.

2. It used the class "text-md-left", which does not exist in Bootstrap 5.

   I checked the Bootstrap documentation and replaced it with "text-md-start".
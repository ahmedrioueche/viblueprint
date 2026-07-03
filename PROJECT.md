# PROJECT.md

# ViBlueprint

> **Plan before you prompt.**

## Vision

ViBlueprint is an architecture planning tool for AI-assisted developers.

Instead of immediately asking an AI to generate code, developers first create a structured blueprint of their application. ViBlueprint helps them understand **what systems their application needs, why they need them, and how those systems fit together** before implementation begins.

The goal is to help developers stop **"prompting and praying"** and start building applications with a clear architecture.

---

# Problem

Modern AI coding assistants can generate features extremely quickly, but they do not reliably teach developers how to architect an application.

Many AI-assisted developers:

- Don't know which systems a professional application should contain.
- Forget important parts of their application.
- Build features in an inconsistent order.
- End up with difficult-to-maintain projects.
- Cannot confidently explain the architecture of their own software.

AI is an excellent engineer.

ViBlueprint aims to be the architect.

---

# Solution

Users describe the application they want to build.

ViBlueprint generates an architecture blueprint tailored to the selected technology stack.

Instead of receiving one giant prompt, users receive an organized collection of application systems.

For each system they can:

- Understand why it exists.
- Learn how it works.
- See how it connects to other systems.
- Choose an implementation strategy.
- Generate prompts for their AI coding assistant.
- Track implementation progress.

---

# Core Principle

ViBlueprint does **not** replace Claude Code, Cursor, or ChatGPT.

Instead:

ViBlueprint decides **what should be built.**

AI decides **how to build it.**

---

# Target Audience

AI-assisted web developers.

Especially developers who:

- use Claude Code
- use Cursor
- use ChatGPT
- use Gemini
- understand programming basics
- struggle with application architecture

---

# MVP Scope

Support web applications only.

Frontend

- React
- Vue

Backend

- Node.js
- NestJS
- Laravel

Database

- PostgreSQL
- MySQL

Additional stacks can be added later.

---

# User Flow

1. Sign in
2. Create a project
3. Describe the application
4. Select a frontend stack
5. Select a backend stack
6. Select a database
7. Select optional features (authentication, payments, file uploads, etc.)
8. Generate the architecture blueprint
9. Explore systems
10. Generate implementation prompts
11. Build with an AI coding assistant

---

# Core Features

## Project Generator

Generate a structured application architecture from a project idea.

---

## System Blueprint

The application is divided into systems.

Examples:

Frontend

- Project Structure
- Design System
- Components
- Routing
- State Management
- API Layer
- Authentication
- Forms
- Validation
- Internationalization
- Logging
- Documentation

Backend

- Authentication
- Authorization
- Controllers
- Services
- Models
- Validation
- Queues
- Notifications
- File Storage
- Caching
- Logging

---

## Interactive Architecture Graph

The graph is the heart of the application.

Every system is represented as a node.

Users can explore relationships between systems and understand how an application is structured.

Selecting a node opens detailed information including:

- What it is
- Why it exists
- Dependencies
- Related systems
- Recommended implementation
- AI prompt generation
- Completion status

---

## AI Prompt Generation

Every system can generate implementation prompts for AI coding assistants.

Prompts should be:

- focused on a single system
- context-aware
- based on the project's selected stack
- suitable for tools like Claude Code, Cursor, and ChatGPT

---

## Learning

Every system should answer five simple questions:

1. What is it?
2. Why do I need it?
3. When do I need it?
4. How does it connect to the rest of the application?
5. How can I implement it?

Learning should remain concise and practical.

---

## Progress Tracking

Users can track which systems have already been implemented.

The blueprint becomes the project's implementation roadmap.

---

# Design Philosophy

ViBlueprint should feel like a professional developer tool.

Principles:

- Minimal UI
- Fast
- Visual
- Interactive
- Educational
- AI-native
- No unnecessary complexity

The architecture graph should be the central experience.

---

# Future Ideas

Not part of the MVP.

- Repository analysis
- Architecture validation
- VS Code extension
- GitHub integration
- Team collaboration
- Custom templates
- AI architecture reviews
- Project health scoring
- Export architecture documentation
- Support for additional stacks

---

# Mission

Help AI-assisted developers build software like experienced engineers by giving them a clear architectural blueprint before the first line of code is written.

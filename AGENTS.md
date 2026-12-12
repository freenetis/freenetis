# Agent rules

## Working an issue

An issue goes through these steps in this order. None is skipped, and none
starts before the one before it is done.

1. **The user writes the issue** and hands it over in chat.
2. **Analyse and propose.** Read the code the issue touches, the legacy UI's
   included, and write a proposal: what changes and where (backend and
   frontend files), what the user will see, what is left to decide. No code
   is changed yet.
3. **Have the proposal reviewed.** A fresh agent, as below, gets the issue in
   its own words, the proposal and the files it names, and checks that the
   proposal does what the issue asks, fits the code and the legacy
   behaviour, and misses no case; it suggests changes.
4. **Weigh the review.** Take in what is right, say why not where it is
   wrong, then put the proposal to the user, naming what the review found
   and what came of it.
5. **Wait for approval.** The user approves the proposal or asks for
   changes; rework it until it is approved. Only then is code written.
6. **Have the implementation reviewed.** Once it is implemented and
   verified, at most two rounds of fresh agents check it for security, UI,
   UX and any other flaws, briefed as below. Fix what is real after each
   round.
7. **Demonstrate it.** Show the user the new feature or fix in the browser
   pane, in one tab or more, and walk them through the changes.
8. **Commit.** Once the user accepts the demo, commit and mark the issue
   resolved - `Resolves #N` on the frontend commit,
   `Ref freenetis/freenetis-frontend#N` on a backend one - unless the user
   asks otherwise. Pushing stays the user's.

## Hand every finished task to an independent review

A task or an issue is not done when the code is written - it is done when
somebody else has read it. Once the work is implemented and verified, start
a **fresh agent** (the Agent tool, its own context, not a fork of yours) and
have it review the change before the work is reported as finished: for an
issue before the demo and the commit (steps 6 to 8 of "Working an issue"),
for any other task once it is committed.

The brief is all that agent will know, so it carries:

- what the task or issue asked for, in its own words,
- which files were changed, named, and on which branch or commits,
- what to look for: does the change do what was asked, is anything
  half-done, does it break the legacy UI, do the tests prove what they
  claim, is there a case the implementation misses.

Give it the change to read, not the conclusions to agree with - a reviewer
handed a verdict returns it confirmed.

Then act on what comes back: fix what is real, say plainly why not where the
finding is wrong, and only then report the task as done, naming what the
review found and what was done about it.

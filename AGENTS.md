# Agent rules

## Hand every finished task to an independent review

A task or an issue is not done when the code is written - it is done when
somebody else has read it. Once the work is implemented, verified and
committed, start a **fresh agent** (the Agent tool, its own context, not a
fork of yours) and have it review the change before the work is reported as
finished.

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

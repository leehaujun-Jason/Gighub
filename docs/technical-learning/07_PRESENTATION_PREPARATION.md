# Presentation preparation

## Study sessions

1. Trace `/jobs` from `public/index.php` to the rendered list. Explain three tiers, MVC-style separation, and how to find the SQL.
2. Trace freelancer skills to the recommendation card. Calculate Jaccard by hand, then explain eligibility, threshold, deterministic ranking and browse annotations.
3. Walk a funded project from bid and award to milestone and final acceptance. Sketch wallet, ledger, escrow and disbursement rows. Explain the two payment policies.
4. Explain authentication, role and ownership, CSRF and authorized downloads. Rehearse a short walkthrough with synthetic records if a separate isolated environment is available.

## Practice questions

1. Where does an HTTP request enter GigHub? How does it reach a controller?
2. Explain the difference between a service and a repository. Why does a funding workflow need both?
3. What happens from entering a password to reaching an authenticated workspace?
4. Calculate Jaccard when the freelancer has {PHP, SQL, JS} and the job needs {PHP, CSS, HTML}. Does it qualify? What if the job also requires React?
5. Locate the matching query, scoring method and tie-breaker. Explain why a low score can still appear in marketplace browse.
6. A progressive contract holds RM200. What are the first payment, second payment and remaining final amount? Where is the money before release?
7. Why could a pending progressive bid fail to award if the row query returned an ID and status only? Where would you look?
8. A download request includes a valid attachment ID. What stops a different signed-in user from downloading it?
9. Why keep a revised submission as a separate attempt? How can you distinguish review approval from payment settlement?
10. A confirmation request is repeated while the first is committing. Which controls prevent charging twice?

## Model answers

1. “Apache sends the request to the PHP front controller. It reads the method and route, and the router registered in `bootstrap/app.php` calls a controller. The entry point sends back the controller's response.”
2. “A service owns rules and coordinates work. A repository performs SQL. Funding needs rules about who can fund and when, and SQL for locking the job, debiting the wallet and recording the payment.”
3. “The authentication service checks the stored password hash and account eligibility. The session carries identity, and protected routes check it along with the role and ownership needed for the action.”
4. “There is one shared skill and five distinct skills, so the result is 20 percent and qualifies. Adding React changes it to one sixth, which falls below the cutoff.”
5. “I start with `JobMatchingRepository::getCandidateJobsForFreelancer` and then `MatchingService::computeJaccard` and `rankRecommendations`. Ties prefer newer jobs, then larger IDs. Browse enriches the existing search results with scores.”
6. “The first milestone releases RM60. The second raises the cumulative paid amount to RM100, so it releases RM40. The final payment releases the remaining RM100. The unpaid part is held in escrow.”
7. “The service reads the bid amount for the progressive minimum check. I would compare `AwardService::award` with the columns selected by `BidRepository::bidOnJob`.”
8. “The download handler checks the signed-in account and its relationship to the job or conversation. It resolves the private file through the authorized metadata instead of serving it from a public path.”
9. “Separate attempts preserve what was submitted and which version received feedback. Approval records the review decision, while the settlement code checks and posts the financial transition.”
10. “The service locks relevant rows and checks current transaction state and operation identity. Unique keys and the database transaction keep duplicate requests from creating a second payment or leaving wallet and ledger out of sync.”

## Readiness checklist

- [ ] I can find the route, controller, service, repository, view and tables without relying on line numbers.
- [ ] I can calculate Jaccard and explain why adding unmatched skills lowers it.
- [ ] I can distinguish award, funding, approval and settlement.
- [ ] I can explain rollback of application transactions and why an already completed payment needs policy-aware handling.
- [ ] I can describe what the project simulates and what historical verification reports actually establish.

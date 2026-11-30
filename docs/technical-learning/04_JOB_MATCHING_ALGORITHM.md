# Job matching algorithm

GigHub uses Jaccard similarity to compare a freelancer's registered skill IDs with a job's required skill IDs. For skill sets A and B, the score is **|A ∩ B| / |A ∪ B|**. The intersection counts shared skills. The union counts every distinct skill appearing in either set. 中文提示：分母是双方技能合并去重后的数量，分子是共有技能数。

## Data path

1. [FreelancerWorkspaceController::index](../../app/Controllers/FreelancerWorkspaceController.php) loads an eligible freelancer's registered skills through [JobMatchingRepository::getFreelancerSkills](../../app/Repositories/JobMatchingRepository.php). The query joins `user_skills` to `skills`.
2. `getCandidateJobsForFreelancer` considers open jobs owned by active, verified Clients and uses an `EXISTS` query against `job_skills` for at least one overlap. `populateJobSkillsBatched` loads all requirements in chunks of 100 jobs to avoid querying each job separately.
3. [MatchingService::computeJaccard](../../app/Services/MatchingService.php) converts skill IDs to integers and deduplicates each set. Its result includes the score and formatted percentage, intersection and union IDs and counts, and a threshold flag.
4. `rankRecommendations` retains matches at or above 20%, then sorts by unrounded score descending, creation time descending and job ID descending. It slices the list after sorting. Default limit is 10. Existing bid status is an annotation. The view also gets matched and unmatched job skills.
5. [PublicJobController::index](../../app/Controllers/PublicJobController.php) uses `enrichBrowsedJobs` for eligible freelancers. It adds match scores and matched skill flags while preserving ordinary browse filtering, order and pagination.

## Actual PHP excerpts

```php
$setA = array_values(array_unique(array_map('intval', $freelancerSkillIds)));
$setB = array_values(array_unique(array_map('intval', $jobSkillIds)));

$intersection = array_values(array_intersect($setA, $setB));
$union = array_values(array_unique(array_merge($setA, $setB)));
```

After handling empty union or no overlap, the method computes:

```php
$meetsThreshold = ($interCount * 5 >= $unionCount);
$score = (float)$interCount / (float)$unionCount;
$percentageValue = round($score * 100, 1);
```

The integer check implements an inclusive one-fifth cutoff without floating-point rounding. The score controls ranking. The percentage controls display. Empty or disjoint sets return zero and fail the recommendation cutoff.

## Worked example

Freelancer skills are PHP, SQL and JavaScript. A job asks for PHP, SQL and CSS. The shared set is PHP and SQL. The full set has four distinct skills, so the match is 2/4 = **50.0%**. With one shared skill and five distinct skills, the result is exactly **20.0%** and qualifies. One shared skill out of six gives **16.7%** and does not qualify.

Jaccard is a reasonable fit because skill IDs are sets, scoring is deterministic, and the result is easy to explain. All skills have the same weight. The score does not encode proficiency, related skills, experience, budget or interest. Additional unmatched profile skills can lower the score. The cutoff, job eligibility, tie-breaks and result limit are GigHub policy rather than properties of Jaccard.

[tests/matching.php](../../tests/matching.php) covers exact cutoff, disjoint and empty sets, duplicate and string IDs, deterministic ranking, limiting and browse enrichment. This guide documents inspected code and test cases.

<skills_system priority="1">

## Available Skills

<!-- SKILLS_TABLE_START -->
<usage>
When users ask you to perform tasks, check if any of the available skills below can help complete the task more effectively. Skills provide specialized capabilities and domain knowledge.

How to use skills:
- Invoke: Bash("composer read-skill <skill-name>")
- The skill content will load with detailed instructions on how to complete the task
- IMPORTANT: Always cd to the Base Directory shown in output before executing scripts or accessing bundled resources

Usage notes:
- For project-specific tasks, only use skills listed in <available_skills> below
- Note: Native capabilities (e.g., via the Skill tool) remain available alongside project skills
- Do not invoke a skill that is already loaded in your context
- Each skill invocation is stateless
</usage>

<available_skills>

<skill>
<name>security-audit</name>
<description>Use when conducting security assessments, CVSS scoring, or auditing PHP/TYPO3 projects against OWASP Top 10 and CWE Top 25.</description>
<location>C:/xampp/htdocs/raya-konstruksi/vendor/netresearch/security-audit-skill/skills/security-audit</location>
</skill>

</available_skills>
<!-- SKILLS_TABLE_END -->

</skills_system>

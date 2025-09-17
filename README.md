# Apache .htaccess Processing Order - Test Results

For the practical minded read `test-requests.http` for the test examples.

If you don't have a JetBrains IDE you can run the test file with this command:
```shell
docker run --rm -i -v $(pwd):/workdir --network host jetbrains/intellij-http-client:242.19890.14 -D --insecure test-requests.http
```

## Key Finding

**Only `mod_rewrite` rules are affected by subdirectory `.htaccess` files.** Other Apache directives (headers, access control, etc.) continue to be inherited normally.

## Apache Processing Behavior

Apache processes `.htaccess` files in a **hierarchical merge**, not an execution sequence:

1. **Configuration Merge**: Apache reads all `.htaccess` files from root to target directory
2. **Module-Specific Processing**: Different modules handle inheritance differently
3. **Single Pass**: Request processed once through merged configuration

### mod_rewrite Specific Behavior
- Creates **separate rewrite contexts** for each directory with `RewriteEngine On`
- Subdirectory rewrite context **completely replaces** parent rewrite context by default
- **No inheritance** unless explicitly enabled with `RewriteOptions Inherit`
- **Critical**: It's the presence of `RewriteEngine On` that triggers this behavior, not actual rewrite rules

### Other Modules (Normal Inheritance)
- Follow standard Apache configuration inheritance
- Child directory inherits parent rules unless explicitly overridden

## Test Results

### ✅ Parent rules ARE inherited by subdirectories:
- **Custom headers** (`Header` directives)
- **File access restrictions** (`<Files>`, `Require` directives)
- **Other non-rewrite directives**

### ❌ Parent rewrite rules are NOT inherited when:
- Subdirectory has `.htaccess` with `RewriteEngine On` (even with zero actual rules)
- Subdirectory has `.htaccess` with `RewriteEngine Off`
- This applies regardless of whether subdirectory rules match the request
- **All-or-nothing replacement**: Parent rewrite rules are completely ignored, not partially applied

## Critical Discovery: Parent Blocking Rules

**Parent rewrite rules that would "block" access to a subdirectory are powerless if that subdirectory has its own `.htaccess` with `RewriteEngine On`.**

### Test Results: Directory Access Control
- **`/blocked-folder/`** (with `.htaccess`): Parent blocking rule ignored, subdirectory rules executed
- **`/blocked-folder-no-htaccess/`** (no `.htaccess`): Parent blocking rule works normally

This proves Apache processes directories as **independent rewrite domains**, not as a hierarchical rule cascade.

## Practical Impact

This explains why HTTPS redirects fail for URLs in subdirectories with `.htaccess` files - the `mod_rewrite` rules are completely overridden, while other security and configuration rules continue to work.

## Test Environment

Run `docker compose up -d` to start the Apache test environment on:
- HTTP: `localhost:8080`
- HTTPS: `localhost:8443`

Use the JetBrains HTTP client test file `test-requests.http` to verify the behavior.

## Solutions

### Option 1: Add HTTPS redirect to each subdirectory
Add the HTTPS redirect rule directly to each subdirectory's `.htaccess` file.

### Option 2: Use RewriteOptions Inherit
Add `RewriteOptions Inherit` to subdirectory `.htaccess` files to inherit parent rewrite rules:

```apache
RewriteEngine On
RewriteOptions Inherit
# Your subdirectory-specific rules here
```

**Note**: With `Inherit`, parent rules apply **after** subdirectory rules. Use `InheritBefore` for parent rules to apply first.

## Official Documentation

- [Apache mod_rewrite Documentation](https://httpd.apache.org/docs/current/mod/mod_rewrite.html)
- [RewriteOptions Directive](https://httpd.apache.org/docs/current/mod/mod_rewrite.html#rewriteoptions)

The Apache documentation states: *"By default, mod_rewrite overrides rules when merging sections in the same context. Without specifying Inherit, only the RewriteRules stated in the last section are considered."*

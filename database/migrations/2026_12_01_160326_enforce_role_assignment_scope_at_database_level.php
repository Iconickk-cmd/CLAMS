<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION clams_validate_role_user_scope()
RETURNS trigger AS $$
DECLARE
    user_account_type varchar(20);
    role_scope varchar(20);
BEGIN
    SELECT account_type
    INTO user_account_type
    FROM users
    WHERE id = NEW.user_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Cannot assign a role to a missing user.';
    END IF;

    SELECT scope
    INTO role_scope
    FROM roles
    WHERE id = NEW.role_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Cannot assign a missing role.';
    END IF;

    IF user_account_type <> role_scope THEN
        RAISE EXCEPTION
            'Role scope "%" does not match user account type "%".',
            role_scope,
            user_account_type;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER role_user_scope_guard
BEFORE INSERT OR UPDATE OF user_id, role_id
ON role_user
FOR EACH ROW
EXECUTE FUNCTION clams_validate_role_user_scope();


CREATE OR REPLACE FUNCTION clams_validate_user_role_scope_change()
RETURNS trigger AS $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM role_user
        INNER JOIN roles ON roles.id = role_user.role_id
        WHERE role_user.user_id = NEW.id
          AND roles.scope <> NEW.account_type
    ) THEN
        RAISE EXCEPTION
            'Cannot change account type because existing role assignments have a different scope.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER users_role_scope_guard
BEFORE UPDATE OF account_type
ON users
FOR EACH ROW
WHEN (OLD.account_type IS DISTINCT FROM NEW.account_type)
EXECUTE FUNCTION clams_validate_user_role_scope_change();


CREATE OR REPLACE FUNCTION clams_validate_role_scope_change()
RETURNS trigger AS $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM role_user
        INNER JOIN users ON users.id = role_user.user_id
        WHERE role_user.role_id = NEW.id
          AND users.account_type <> NEW.scope
    ) THEN
        RAISE EXCEPTION
            'Cannot change role scope because existing users have a different account type.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER roles_role_scope_guard
BEFORE UPDATE OF scope
ON roles
FOR EACH ROW
WHEN (OLD.scope IS DISTINCT FROM NEW.scope)
EXECUTE FUNCTION clams_validate_role_scope_change();
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS roles_role_scope_guard ON roles;
DROP TRIGGER IF EXISTS users_role_scope_guard ON users;
DROP TRIGGER IF EXISTS role_user_scope_guard ON role_user;

DROP FUNCTION IF EXISTS clams_validate_role_scope_change();
DROP FUNCTION IF EXISTS clams_validate_user_role_scope_change();
DROP FUNCTION IF EXISTS clams_validate_role_user_scope();
SQL);
    }
};
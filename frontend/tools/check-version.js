const fs = require("fs");
const path = require("path");

const pkgPath = path.join(__dirname, "..", "package.json");
const versionFile = path.join(__dirname, "last-version.txt");

const pkg = JSON.parse(fs.readFileSync(pkgPath, "utf8"));
const currentVersion = pkg.version;

if (!fs.existsSync(versionFile)) {
  fs.writeFileSync(versionFile, currentVersion);
  console.log("First run: version registered:", currentVersion);
  process.exit(0);
}

const lastVersion = fs.readFileSync(versionFile, "utf8").trim();

if (lastVersion === currentVersion) {
  console.error(
    "\n❌ ERROR: You have not updated the version in package.json.\n" +
      "   Current version: " + currentVersion + "\n" +
      "   You must increase the version before building.\n"
  );
  process.exit(1);
}

fs.writeFileSync(versionFile, currentVersion);
console.log("✔ Version updated:", currentVersion);

; ============================================================
; MonHotel-Setup - Script Inno Setup principal
; ============================================================

#define MyAppId "{{A19A57A5-2F44-4AA7-B4D4-E314AB188401}"
#define MyAppName "HotelPro_Reception"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "HotelPro_Reception"
#define MyAppExeName "MonHotel-Launcher.url"

[Setup]
AppId={#MyAppId}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppPublisher={#MyAppPublisher}
DefaultDirName={autopf}\MonHotel
DefaultGroupName=MonHotel
OutputDir=.
OutputBaseFilename=MonHotel-Setup
Compression=lzma2
SolidCompression=yes
PrivilegesRequired=admin
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0
WizardStyle=modern
DisableDirPage=yes
DisableProgramGroupPage=yes
SetupLogging=yes
UninstallDisplayIcon={app}\assets\setup.ico

[Languages]
Name: "french"; MessagesFile: "compiler:Languages\French.isl"

[Tasks]
Name: "desktopicon"; Description: "Créer un raccourci sur le bureau"; Flags: unchecked
Name: "openapp"; Description: "Ouvrir l'application maintenant"; Flags: checkedonce

[Files]
; Scripts
Source: "install.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "uninstall.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "scripts\check-prerequisites.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
Source: "scripts\install-laragon.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
Source: "scripts\deploy-laravel.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
Source: "scripts\configure-database.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
Source: "scripts\configure-network.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
Source: "scripts\optimize-laravel.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
Source: "scripts\create-shortcuts.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
Source: "scripts\rollback.ps1"; DestDir: "{app}\scripts"; Flags: ignoreversion
; Assets embarqués
Source: "assets\logo.bmp"; DestDir: "{app}\assets"; Flags: ignoreversion
Source: "assets\laragon-wamp.exe"; DestDir: "{app}\assets"; Flags: ignoreversion
Source: "assets\app.zip"; DestDir: "{app}\assets"; Flags: ignoreversion
Source: "assets\setup.ico"; DestDir: "{app}\assets"; Flags: ignoreversion skipifsourcedoesntexist

[Icons]
Name: "{autoprograms}\MonHotel\Désinstaller MonHotel"; Filename: "{uninstallexe}"
Name: "{autodesktop}\Hotel App"; Filename: "{app}\{#MyAppExeName}"; Tasks: desktopicon

[Run]
Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; \
  Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\install.ps1"" -HotelName ""{code:GetHotelName}"" -AdminPassword ""{code:GetAdminPassword}"" -DbPassword ""{code:GetDbPassword}"" -DetectedIP ""{code:GetDetectedIP}"" -WebPort ""{code:GetSelectedPort}"" -InstallRoot ""{app}"" -CreateDesktopShortcut ""{code:GetDesktopShortcutFlag}"""; \
  StatusMsg: "Installation des composants serveur et de l'application..."; \
  Flags: runhidden waituntilterminated
Filename: "{code:GetAppUrl}"; Flags: postinstall shellexec skipifsilent; Tasks: openapp

[UninstallRun]
Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; \
  Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\uninstall.ps1"" -InstallRoot ""{app}"""; \
  RunOnceId: "MonHotelUninstall"; \
  Flags: runhidden waituntilterminated

[Code]
var
  HotelPage: TWizardPage;
  SummaryPage: TWizardPage;
  EditHotelName: TNewEdit;
  EditAdminPassword: TNewEdit;
  EditDbPassword: TNewEdit;
  LabelSummary1: TNewStaticText;
  LabelSummary2: TNewStaticText;
  LabelSummaryIP: TNewStaticText;
  LabelSummaryPort: TNewStaticText;
  DetectedIP: string;
  SelectedPort: string;

function TrimCRLF(const S: string): string;
var
  T: string;
begin
  T := S;
  StringChangeEx(T, #13, '', True);
  StringChangeEx(T, #10, '', True);
  Result := Trim(T);
end;

function ExecAndReadStdOut(const CommandLine, OutputFile: string): string;
var
  ResultCode: Integer;
  Content: AnsiString;
begin
  Result := '';
  if FileExists(OutputFile) then
    DeleteFile(OutputFile);

  if Exec(ExpandConstant('{cmd}'), '/C ' + CommandLine + ' > "' + OutputFile + '" 2>&1', '', SW_HIDE, ewWaitUntilTerminated, ResultCode) then
  begin
    if FileExists(OutputFile) then
    begin
      LoadStringFromFile(OutputFile, Content);
      Result := TrimCRLF(Content);
    end;
  end;
end;

function DetectLocalIP: string;
var
  OutFile: string;
  Cmd: string;
begin
  OutFile := ExpandConstant('{tmp}\monhotel_ip.txt');
  Cmd :=
    '"' + ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe') + '" -NoProfile -ExecutionPolicy Bypass -Command ' +
    '"$route = Get-NetRoute -DestinationPrefix ''0.0.0.0/0'' -AddressFamily IPv4 -ErrorAction SilentlyContinue | ' +
    'Where-Object { $_.NextHop -ne ''0.0.0.0'' } | Sort-Object RouteMetric, InterfaceMetric | Select-Object -First 1; ' +
    '$ip = $null; ' +
    'if($route){ ' +
    '  $ip = Get-NetIPAddress -AddressFamily IPv4 -InterfaceIndex $route.InterfaceIndex -ErrorAction SilentlyContinue | ' +
    '    Where-Object { $_.IPAddress -notlike ''127.*'' -and $_.IPAddress -notlike ''169.254.*'' } | ' +
    '    Select-Object -First 1 -ExpandProperty IPAddress ' +
    '}; ' +
    'if([string]::IsNullOrWhiteSpace($ip)){ ' +
    '  $ip = Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue | ' +
    '    Where-Object { $_.IPAddress -notlike ''127.*'' -and $_.IPAddress -notlike ''169.254.*'' -and $_.InterfaceAlias -notmatch ''vEthernet|Virtual|VPN|Loopback'' } | ' +
    '    Sort-Object InterfaceMetric | Select-Object -First 1 -ExpandProperty IPAddress ' +
    '}; ' +
    'if([string]::IsNullOrWhiteSpace($ip)){''127.0.0.1''} else {$ip}"';

  Result := ExecAndReadStdOut(Cmd, OutFile);
  if Result = '' then
    Result := '127.0.0.1';
end;

function IsPortBusy(const Port: string): Boolean;
var
  OutFile: string;
  Cmd: string;
  Value: string;
begin
  OutFile := ExpandConstant('{tmp}\monhotel_port.txt');
  Cmd :=
    '"' + ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe') + '" -NoProfile -ExecutionPolicy Bypass -Command ' +
    '"$busy=Get-NetTCPConnection -State Listen -LocalPort ' + Port + ' -ErrorAction SilentlyContinue; if($busy){''USED''} else {''FREE''}"';
  Value := UpperCase(ExecAndReadStdOut(Cmd, OutFile));
  Result := (Value = 'USED');
end;

function InitializeSetup(): Boolean;
begin
  Result := True;
  SelectedPort := '80';
  if IsPortBusy('80') then
  begin
    if MsgBox(
      'Un autre programme utilise le port réseau 80.'#13#10 +
      'Voulez-vous utiliser le port 8080 à la place ?',
      mbConfirmation,
      MB_YESNO
    ) = IDYES then
    begin
      SelectedPort := '8080';
    end
    else
    begin
      Result := False;
    end;
  end;
end;

procedure InitializeWizard();
begin
  DetectedIP := DetectLocalIP;
  WizardForm.WelcomeLabel1.Caption := 'Bienvenue dans l''assistant d''installation de MonHotel';
  WizardForm.WelcomeLabel2.Caption := 'Installation guidée en quelques clics, sans configuration technique.';

  HotelPage := CreateCustomPage(
    wpWelcome,
    'Informations de l''hôtel',
    'Renseignez les informations ci-dessous.'
  );

  with TNewStaticText.Create(HotelPage) do
  begin
    Parent := HotelPage.Surface;
    Left := 0;
    Top := 8;
    Caption := 'Nom de l''hôtel';
  end;

  EditHotelName := TNewEdit.Create(HotelPage);
  EditHotelName.Parent := HotelPage.Surface;
  EditHotelName.Left := 0;
  EditHotelName.Top := 26;
  EditHotelName.Width := HotelPage.SurfaceWidth;

  with TNewStaticText.Create(HotelPage) do
  begin
    Parent := HotelPage.Surface;
    Left := 0;
    Top := 62;
    Caption := 'Mot de passe administrateur souhaité';
  end;

  EditAdminPassword := TNewEdit.Create(HotelPage);
  EditAdminPassword.Parent := HotelPage.Surface;
  EditAdminPassword.Left := 0;
  EditAdminPassword.Top := 80;
  EditAdminPassword.Width := HotelPage.SurfaceWidth;
  EditAdminPassword.PasswordChar := '*';

  with TNewStaticText.Create(HotelPage) do
  begin
    Parent := HotelPage.Surface;
    Left := 0;
    Top := 116;
    Caption := 'Mot de passe base de données souhaité';
  end;

  EditDbPassword := TNewEdit.Create(HotelPage);
  EditDbPassword.Parent := HotelPage.Surface;
  EditDbPassword.Left := 0;
  EditDbPassword.Top := 134;
  EditDbPassword.Width := HotelPage.SurfaceWidth;
  EditDbPassword.PasswordChar := '*';

  SummaryPage := CreateCustomPage(
    HotelPage.ID,
    'Résumé',
    'L''application va être installée sur ce PC.'
  );

  LabelSummary1 := TNewStaticText.Create(SummaryPage);
  LabelSummary1.Parent := SummaryPage.Surface;
  LabelSummary1.Left := 0;
  LabelSummary1.Top := 12;
  LabelSummary1.Caption := 'Elle sera accessible depuis tous les appareils de votre réseau.';

  LabelSummary2 := TNewStaticText.Create(SummaryPage);
  LabelSummary2.Parent := SummaryPage.Surface;
  LabelSummary2.Left := 0;
  LabelSummary2.Top := 34;
  LabelSummary2.Caption := 'URL finale :';

  LabelSummaryIP := TNewStaticText.Create(SummaryPage);
  LabelSummaryIP.Parent := SummaryPage.Surface;
  LabelSummaryIP.Left := 0;
  LabelSummaryIP.Top := 56;
  LabelSummaryIP.Caption := '';

  LabelSummaryPort := TNewStaticText.Create(SummaryPage);
  LabelSummaryPort.Parent := SummaryPage.Surface;
  LabelSummaryPort.Left := 0;
  LabelSummaryPort.Top := 78;
  LabelSummaryPort.Caption := '';
end;

function GetAppUrl(Param: string): string;
begin
  if SelectedPort = '80' then
    Result := 'http://' + DetectedIP
  else
    Result := 'http://' + DetectedIP + ':' + SelectedPort;
end;

procedure CurPageChanged(CurPageID: Integer);
begin
  if CurPageID = SummaryPage.ID then
  begin
    LabelSummaryIP.Caption := GetAppUrl('');
    LabelSummaryPort.Caption := 'Port utilisé : ' + SelectedPort;
  end;

  if CurPageID = wpReady then
    WizardForm.NextButton.Caption := 'Installer';

  if CurPageID = wpFinished then
  begin
    WizardForm.FinishedHeadingLabel.Caption := 'Installation terminée avec succès !';
    WizardForm.FinishedLabel.Caption :=
      'Votre application est accessible sur : ' + GetAppUrl('') + #13#10 +
      'Partagez cette adresse avec tous vos appareils.';
  end;
end;

function NextButtonClick(CurPageID: Integer): Boolean;
begin
  Result := True;
  if CurPageID = HotelPage.ID then
  begin
    if Trim(EditHotelName.Text) = '' then
    begin
      MsgBox('Veuillez saisir le nom de l''hôtel.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if Length(Trim(EditAdminPassword.Text)) < 8 then
    begin
      MsgBox('Le mot de passe administrateur doit contenir au moins 8 caractères.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if Length(Trim(EditDbPassword.Text)) < 8 then
    begin
      MsgBox('Le mot de passe base de données doit contenir au moins 8 caractères.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
  end;
end;

procedure CurStepChanged(CurStep: TSetupStep);
var
  UrlFile: AnsiString;
begin
  if CurStep = ssPostInstall then
  begin
    UrlFile := '[InternetShortcut]' + #13#10 + 'URL=' + GetAppUrl('') + #13#10;
    SaveStringToFile(ExpandConstant('{app}\{#MyAppExeName}'), UrlFile, False);
  end;
end;

function GetHotelName(Param: string): string;
begin
  Result := Trim(EditHotelName.Text);
end;

function GetAdminPassword(Param: string): string;
begin
  Result := Trim(EditAdminPassword.Text);
end;

function GetDbPassword(Param: string): string;
begin
  Result := Trim(EditDbPassword.Text);
end;

function GetDetectedIP(Param: string): string;
begin
  Result := DetectedIP;
end;

function GetSelectedPort(Param: string): string;
begin
  Result := SelectedPort;
end;

function GetDesktopShortcutFlag(Param: string): string;
begin
  if WizardIsTaskSelected('desktopicon') then
    Result := 'true'
  else
    Result := 'false';
end;
